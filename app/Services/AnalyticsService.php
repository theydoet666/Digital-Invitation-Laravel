<?php

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Enums\PaymentStatus;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function getAdminDashboardData(Carbon $startDate, Carbon $endDate): array
    {
        $start = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->endOfDay();

        $invitationCounts = Invitation::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalInvitations = (int) $invitationCounts->sum();
        $draftInvitations = (int) ($invitationCounts[InvitationStatus::Draft->value] ?? 0);
        $publishedInvitations = (int) ($invitationCounts[InvitationStatus::Published->value] ?? 0);

        $verifiedRevenue = (float) Payment::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween(DB::raw('COALESCE(paid_at, created_at)'), [$start, $end])
            ->sum('amount');

        $pendingPaymentsCount = Payment::query()
            ->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::Submitted->value])
            ->count();

        $pendingPayments = Payment::query()
            ->with(['order.user:id,name,email', 'order.package:id,name'])
            ->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::Submitted->value])
            ->latest()
            ->limit(5)
            ->get();

        $months = $this->buildMonthSeries($start, $end);

        $revenueByMonth = $this->aggregateMonthlySum(
            Payment::query()
                ->where('status', PaymentStatus::Paid->value)
                ->whereBetween(DB::raw('COALESCE(paid_at, created_at)'), [$start, $end]),
            'COALESCE(paid_at, created_at)',
            'amount'
        );

        $usersByMonth = $this->aggregateMonthlyCount(
            User::query()->whereBetween('created_at', [$start, $end]),
            'created_at'
        );

        $invitationsByMonth = $this->aggregateMonthlyCount(
            Invitation::query()->whereBetween('created_at', [$start, $end]),
            'created_at'
        );

        $recentActivities = $this->getRecentActivities();

        return [
            'kpis' => [
                'total_users' => User::query()->count(),
                'total_invitations' => $totalInvitations,
                'draft_invitations' => $draftInvitations,
                'published_invitations' => $publishedInvitations,
                'total_orders' => Order::query()->whereBetween('created_at', [$start, $end])->count(),
                'verified_revenue' => $verifiedRevenue,
                'pending_payments' => $pendingPaymentsCount,
            ],
            'charts' => [
                'labels' => $months->map(fn (string $ym) => Carbon::createFromFormat('Y-m', $ym)->translatedFormat('M Y'))->values()->all(),
                'revenue' => $months->map(fn (string $ym) => (float) ($revenueByMonth[$ym] ?? 0))->values()->all(),
                'users' => $months->map(fn (string $ym) => (int) ($usersByMonth[$ym] ?? 0))->values()->all(),
                'invitations' => $months->map(fn (string $ym) => (int) ($invitationsByMonth[$ym] ?? 0))->values()->all(),
            ],
            'pending_payments' => $pendingPayments,
            'recent_activities' => $recentActivities,
        ];
    }

    private function buildMonthSeries(Carbon $start, Carbon $end): Collection
    {
        $period = CarbonPeriod::create($start->copy()->startOfMonth(), '1 month', $end->copy()->startOfMonth());

        return collect($period)->map(fn (Carbon $date) => $date->format('Y-m'));
    }

    private function aggregateMonthlySum($query, string $dateExpression, string $sumColumn): Collection
    {
        $monthExpr = $this->monthSqlExpression($dateExpression);

        return $query
            ->selectRaw("{$monthExpr} as ym, SUM({$sumColumn}) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');
    }

    private function aggregateMonthlyCount($query, string $dateExpression): Collection
    {
        $monthExpr = $this->monthSqlExpression($dateExpression);

        return $query
            ->selectRaw("{$monthExpr} as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');
    }

    private function monthSqlExpression(string $columnExpression): string
    {
        /** @var ConnectionInterface $connection */
        $connection = DB::connection();

        if ($connection->getDriverName() === 'sqlite') {
            return "strftime('%Y-%m', {$columnExpression})";
        }

        return "DATE_FORMAT({$columnExpression}, '%Y-%m')";
    }

    private function getRecentActivities(): Collection
    {
        $recentOrders = Order::query()
            ->with('user:id,name')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Order $order) => [
                'type' => 'Order',
                'title' => "Order {$order->order_number} oleh " . ($order->user?->name ?? 'User'),
                'status' => $order->status->value,
                'timestamp' => $order->created_at,
            ]);

        $recentInvitations = Invitation::query()
            ->with('user:id,name')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Invitation $inv) => [
                'type' => 'Undangan',
                'title' => "{$inv->title} (" . ($inv->user?->name ?? 'User') . ')',
                'status' => $inv->status->value,
                'timestamp' => $inv->created_at,
            ]);

        return $recentOrders
            ->concat($recentInvitations)
            ->sortByDesc('timestamp')
            ->take(8)
            ->values();
    }
}

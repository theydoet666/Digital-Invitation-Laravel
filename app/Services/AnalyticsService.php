<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\InvitationStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Invitation;
use App\Models\InvitationView;
use App\Models\InvitationVisitor;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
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

    public function getAdminReportData(
        Carbon $startDate,
        Carbon $endDate,
        ?OrderStatus $orderStatus = null,
        int $perPage = 15
    ): array {
        $start = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->endOfDay();

        $invitationCounts = Invitation::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $ordersBase = Order::query()
            ->whereBetween('created_at', [$start, $end])
            ->when($orderStatus !== null, fn (Builder $query) => $query->where('status', $orderStatus->value));

        $ordersTotal = (clone $ordersBase)->count();
        $ordersTotalAmount = (float) (clone $ordersBase)->sum('total_amount');

        $orders = (clone $ordersBase)
            ->with([
                'user:id,name',
                'package:id,name',
                'invitation:id,title,slug',
            ])
            ->latest()
            ->paginate($perPage, ['*'], 'orders_page')
            ->withQueryString();

        $paidPaymentsBase = Payment::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween(DB::raw('COALESCE(paid_at, created_at)'), [$start, $end]);

        $verifiedRevenue = (float) (clone $paidPaymentsBase)->sum('amount');

        $pendingPaymentsBase = Payment::query()
            ->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::Submitted->value]);

        $pendingPaymentsCount = (clone $pendingPaymentsBase)->count();
        $pendingPaymentsAmount = (float) (clone $pendingPaymentsBase)->sum('amount');

        $pendingPayments = (clone $pendingPaymentsBase)
            ->with(['order:id,order_number,user_id', 'order.user:id,name', 'order.package:id,name'])
            ->latest()
            ->limit(5)
            ->get();

        $months = $this->buildMonthSeries($start, $end);

        $revenueByMonth = $this->aggregateMonthlySum(
            clone $paidPaymentsBase,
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

        $ordersByMonth = $this->aggregateMonthlyCount(
            clone $ordersBase,
            'created_at'
        );

        return [
            'kpis' => [
                'total_users' => User::query()->count(),
                'new_users' => User::query()->whereBetween('created_at', [$start, $end])->count(),
                'total_invitations' => (int) $invitationCounts->sum(),
                'new_invitations' => Invitation::query()->whereBetween('created_at', [$start, $end])->count(),
                'draft_invitations' => (int) ($invitationCounts[InvitationStatus::Draft->value] ?? 0),
                'published_invitations' => (int) ($invitationCounts[InvitationStatus::Published->value] ?? 0),
                'orders_total' => $ordersTotal,
                'orders_total_amount' => $ordersTotalAmount,
                'verified_revenue' => $verifiedRevenue,
                'pending_payments_count' => $pendingPaymentsCount,
                'pending_payments_amount' => $pendingPaymentsAmount,
            ],
            'charts' => [
                'labels' => $months->map(fn (string $ym) => Carbon::createFromFormat('Y-m', $ym)->translatedFormat('M Y'))->values()->all(),
                'revenue' => $months->map(fn (string $ym) => (float) ($revenueByMonth[$ym] ?? 0))->values()->all(),
                'orders' => $months->map(fn (string $ym) => (int) ($ordersByMonth[$ym] ?? 0))->values()->all(),
                'users' => $months->map(fn (string $ym) => (int) ($usersByMonth[$ym] ?? 0))->values()->all(),
                'invitations' => $months->map(fn (string $ym) => (int) ($invitationsByMonth[$ym] ?? 0))->values()->all(),
            ],
            'orders' => $orders,
            'pending_payments' => $pendingPayments,
            'order_status' => $orderStatus?->value,
        ];
    }

    public function getCustomerOverview(
        User $user,
        Carbon $startDate,
        Carbon $endDate,
        int $perPage = 10
    ): array {
        $start = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->endOfDay();

        $allInvitationIds = Invitation::query()
            ->where('user_id', $user->id)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $invitations = Invitation::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate($perPage, ['id', 'user_id', 'title', 'slug', 'status', 'created_at'], 'invitations_page')
            ->withQueryString();

        $pageIds = $invitations->getCollection()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $pageMetrics = $this->metricsByInvitation($pageIds, $start, $end);

        $invitations->setCollection(
            $invitations->getCollection()->map(function (Invitation $invitation) use ($pageMetrics) {
                $invitation->setAttribute(
                    'analytics',
                    $pageMetrics[$invitation->id] ?? $this->emptyMetrics()
                );

                return $invitation;
            })
        );

        return [
            'stats' => $this->aggregateMetrics($allInvitationIds, $start, $end),
            'charts' => $this->customerVisitorCharts($allInvitationIds, $start, $end),
            'invitations' => $invitations,
        ];
    }

    public function getInvitationAnalytics(
        Invitation $invitation,
        Carbon $startDate,
        Carbon $endDate
    ): array {
        $start = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->endOfDay();
        $ids = [(int) $invitation->id];

        return [
            'invitation' => $invitation,
            'stats' => $this->aggregateMetrics($ids, $start, $end),
            'charts' => $this->customerVisitorCharts($ids, $start, $end),
        ];
    }

    /**
     * @return array{page_views: int, unique_visitors: int}
     */
    public function getCustomerLifetimeVisitorStats(User $user): array
    {
        $ids = Invitation::query()
            ->where('user_id', $user->id)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return $this->aggregateVisitorTotals($ids, null, null);
    }

    /**
     * Hapus data kunjungan yang lebih tua dari masa retensi.
     *
     * @return array{views: int, visitors: int, retention_days: int}
     */
    public function pruneOldAnalytics(): array
    {
        $retentionDays = max(1, (int) config('analytics.retention_days', 180));
        $cutoff = now()->subDays($retentionDays);

        $deletedViews = InvitationView::query()
            ->where('viewed_at', '<', $cutoff)
            ->delete();

        $deletedVisitors = InvitationVisitor::query()
            ->where('last_seen_at', '<', $cutoff)
            ->delete();

        return [
            'views' => (int) $deletedViews,
            'visitors' => (int) $deletedVisitors,
            'retention_days' => $retentionDays,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function emptyMetrics(): array
    {
        return [
            'page_views' => 0,
            'unique_visitors' => 0,
            'rsvp_attending' => 0,
            'rsvp_not_attending' => 0,
            'attending_guests' => 0,
            'total_guests' => 0,
            'total_comments' => 0,
            'pending_comments' => 0,
            'approved_comments' => 0,
        ];
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<string, int>
     */
    private function aggregateMetrics(array $ids, Carbon $start, Carbon $end): array
    {
        if ($ids === []) {
            return $this->emptyMetrics();
        }

        $totals = $this->emptyMetrics();

        foreach ($this->metricsByInvitation($ids, $start, $end) as $metrics) {
            foreach ($metrics as $key => $value) {
                $totals[$key] += $value;
            }
        }

        $visitorTotals = $this->aggregateVisitorTotals($ids, $start, $end);
        $totals['page_views'] = $visitorTotals['page_views'];
        $totals['unique_visitors'] = $visitorTotals['unique_visitors'];

        return $totals;
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, array<string, int>>
     */
    private function metricsByInvitation(array $ids, Carbon $start, Carbon $end): array
    {
        if ($ids === []) {
            return [];
        }

        $metrics = [];

        foreach ($ids as $id) {
            $metrics[(int) $id] = $this->emptyMetrics();
        }

        $viewsByInvitation = DB::table('invitation_views')
            ->whereIn('invitation_id', $ids)
            ->whereBetween('viewed_at', [$start, $end])
            ->selectRaw('invitation_id, COUNT(*) as total')
            ->groupBy('invitation_id')
            ->pluck('total', 'invitation_id');

        foreach ($viewsByInvitation as $invitationId => $total) {
            $key = (int) $invitationId;
            if (isset($metrics[$key])) {
                $metrics[$key]['page_views'] = (int) $total;
            }
        }

        $uniqueByInvitation = DB::table('invitation_views as views')
            ->join('invitation_visitors as visitors', 'visitors.id', '=', 'views.visitor_id')
            ->whereIn('views.invitation_id', $ids)
            ->whereBetween('views.viewed_at', [$start, $end])
            ->selectRaw('views.invitation_id as invitation_id, COUNT(DISTINCT visitors.visitor_token) as total')
            ->groupBy('views.invitation_id')
            ->pluck('total', 'invitation_id');

        foreach ($uniqueByInvitation as $invitationId => $total) {
            $key = (int) $invitationId;
            if (isset($metrics[$key])) {
                $metrics[$key]['unique_visitors'] = (int) $total;
            }
        }

        $rsvpRows = DB::table('invitation_rsvps')
            ->whereIn('invitation_id', $ids)
            ->whereBetween('submitted_at', [$start, $end])
            ->selectRaw('invitation_id, attendance_status, COUNT(*) as submissions, COALESCE(SUM(guest_count), 0) as guests')
            ->groupBy('invitation_id', 'attendance_status')
            ->get();

        foreach ($rsvpRows as $row) {
            $key = (int) $row->invitation_id;
            if (! isset($metrics[$key])) {
                continue;
            }

            if ($row->attendance_status === AttendanceStatus::Attending->value) {
                $metrics[$key]['rsvp_attending'] = (int) $row->submissions;
                $metrics[$key]['attending_guests'] = (int) $row->guests;
            } elseif ($row->attendance_status === AttendanceStatus::NotAttending->value) {
                $metrics[$key]['rsvp_not_attending'] = (int) $row->submissions;
            }
        }

        $guestCounts = DB::table('invitation_guests')
            ->whereIn('invitation_id', $ids)
            ->selectRaw('invitation_id, COUNT(*) as total')
            ->groupBy('invitation_id')
            ->pluck('total', 'invitation_id');

        foreach ($guestCounts as $invitationId => $total) {
            $key = (int) $invitationId;
            if (isset($metrics[$key])) {
                $metrics[$key]['total_guests'] = (int) $total;
            }
        }

        $commentRows = DB::table('invitation_comments')
            ->whereIn('invitation_id', $ids)
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('invitation_id, status, COUNT(*) as total')
            ->groupBy('invitation_id', 'status')
            ->get();

        foreach ($commentRows as $row) {
            $key = (int) $row->invitation_id;
            if (! isset($metrics[$key])) {
                continue;
            }

            $total = (int) $row->total;
            $metrics[$key]['total_comments'] += $total;

            if ($row->status === 'pending') {
                $metrics[$key]['pending_comments'] += $total;
            } elseif ($row->status === 'approved') {
                $metrics[$key]['approved_comments'] += $total;
            }
        }

        return $metrics;
    }

    /**
     * @param  array<int, int>  $ids
     * @return array{page_views: int, unique_visitors: int}
     */
    private function aggregateVisitorTotals(array $ids, ?Carbon $start, ?Carbon $end): array
    {
        if ($ids === []) {
            return ['page_views' => 0, 'unique_visitors' => 0];
        }

        $baseQuery = DB::table('invitation_views as views')
            ->whereIn('views.invitation_id', $ids);

        if ($start !== null && $end !== null) {
            $baseQuery->whereBetween('views.viewed_at', [$start, $end]);
        }

        $pageViews = (clone $baseQuery)->count();

        $uniqueVisitors = (clone $baseQuery)
            ->join('invitation_visitors as visitors', 'visitors.id', '=', 'views.visitor_id')
            ->selectRaw('COUNT(DISTINCT visitors.visitor_token) as aggregate')
            ->value('aggregate');

        return [
            'page_views' => (int) $pageViews,
            'unique_visitors' => (int) $uniqueVisitors,
        ];
    }

    /**
     * @param  array<int, int>  $ids
     * @return array{labels: array<int, string>, views: array<int, int>, unique_visitors: array<int, int>}
     */
    private function customerVisitorCharts(array $ids, Carbon $start, Carbon $end): array
    {
        $days = collect(CarbonPeriod::create(
            $start->copy()->startOfDay(),
            '1 day',
            $end->copy()->startOfDay()
        ))->map(fn (Carbon $day) => $day->format('Y-m-d'));

        $labels = $days
            ->map(fn (string $day) => Carbon::createFromFormat('Y-m-d', $day)->format('d M'))
            ->values()
            ->all();

        if ($ids === []) {
            $zeros = array_fill(0, count($labels), 0);

            return ['labels' => $labels, 'views' => $zeros, 'unique_visitors' => $zeros];
        }

        $viewsByDay = DB::table('invitation_views')
            ->whereIn('invitation_id', $ids)
            ->whereBetween('viewed_at', [$start, $end])
            ->selectRaw($this->daySqlExpression('viewed_at').' as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $uniqueByDay = DB::table('invitation_views as views')
            ->join('invitation_visitors as visitors', 'visitors.id', '=', 'views.visitor_id')
            ->whereIn('views.invitation_id', $ids)
            ->whereBetween('views.viewed_at', [$start, $end])
            ->selectRaw($this->daySqlExpression('views.viewed_at').' as day, COUNT(DISTINCT visitors.visitor_token) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return [
            'labels' => $labels,
            'views' => $days->map(fn (string $day) => (int) ($viewsByDay[$day] ?? 0))->values()->all(),
            'unique_visitors' => $days->map(fn (string $day) => (int) ($uniqueByDay[$day] ?? 0))->values()->all(),
        ];
    }

    private function buildMonthSeries(Carbon $start, Carbon $end): Collection
    {
        $period = CarbonPeriod::create($start->copy()->startOfMonth(), '1 month', $end->copy()->startOfMonth());

        return collect($period)->map(fn (Carbon $date) => $date->format('Y-m'));
    }

    private function aggregateMonthlySum(Builder $query, string $dateExpression, string $sumColumn): Collection
    {
        $monthExpr = $this->monthSqlExpression($dateExpression);

        return $query
            ->selectRaw("{$monthExpr} as ym, SUM({$sumColumn}) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');
    }

    private function aggregateMonthlyCount(Builder $query, string $dateExpression): Collection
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

    private function daySqlExpression(string $columnExpression): string
    {
        /** @var ConnectionInterface $connection */
        $connection = DB::connection();

        if ($connection->getDriverName() === 'sqlite') {
            return "strftime('%Y-%m-%d', {$columnExpression})";
        }

        return "DATE_FORMAT({$columnExpression}, '%Y-%m-%d')";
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
                'title' => "Order {$order->order_number} oleh ".($order->user?->name ?? 'User'),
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
                'title' => "{$inv->title} (".($inv->user?->name ?? 'User').')',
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

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Analytics\DateRangeRequest;
use App\Services\AnalyticsService;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analyticsService
    ) {}

    public function index(DateRangeRequest $request): View
    {
        $endDate = $request->filled('end_date')
            ? Carbon::parse((string) $request->input('end_date'))
            : now();

        $startDate = $request->filled('start_date')
            ? Carbon::parse((string) $request->input('start_date'))
            : $endDate->copy()->subMonths(5)->startOfMonth();

        if ($startDate->gt($endDate)) {
            $endDate = $startDate->copy()->endOfDay();
        }

        $data = $this->analyticsService->getAdminDashboardData($startDate, $endDate);

        return view('admin.dashboard', [
            'kpis' => $data['kpis'],
            'charts' => $data['charts'],
            'pendingPayments' => $data['pending_payments'],
            'recentActivities' => $data['recent_activities'],
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
        ]);
    }
}

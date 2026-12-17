<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Analytics\DateRangeRequest;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analyticsService
    ) {}

    public function index(DateRangeRequest $request): View
    {
        Gate::authorize('viewAny', User::class);

        $orderStatus = $request->orderStatus();

        $data = $this->analyticsService->getAdminReportData(
            $request->startDate(),
            $request->endDate(),
            $orderStatus
        );

        return view('admin.analytics.index', [
            'kpis' => $data['kpis'],
            'charts' => $data['charts'],
            'orders' => $data['orders'],
            'pendingPayments' => $data['pending_payments'],
            'statuses' => OrderStatus::cases(),
            'orderStatus' => $orderStatus?->value,
            'startDate' => $request->startDate()->toDateString(),
            'endDate' => $request->endDate()->toDateString(),
        ]);
    }
}

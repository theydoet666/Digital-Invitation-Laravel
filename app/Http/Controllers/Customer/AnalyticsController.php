<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Analytics\DateRangeRequest;
use App\Models\Invitation;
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
        $startDate = $request->startDate();
        $endDate = $request->endDate();

        $data = $this->analyticsService->getCustomerOverview(
            $request->user(),
            $startDate,
            $endDate
        );

        return view('customer.analytics.index', [
            'stats' => $data['stats'],
            'charts' => $data['charts'],
            'invitations' => $data['invitations'],
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
        ]);
    }

    public function show(DateRangeRequest $request, Invitation $invitation): View
    {
        Gate::authorize('view', $invitation);

        $startDate = $request->startDate();
        $endDate = $request->endDate();

        $data = $this->analyticsService->getInvitationAnalytics(
            $invitation,
            $startDate,
            $endDate
        );

        return view('customer.analytics.show', [
            'invitation' => $data['invitation'],
            'stats' => $data['stats'],
            'charts' => $data['charts'],
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
        ]);
    }
}

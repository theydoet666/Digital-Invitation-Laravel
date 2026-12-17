<?php

namespace App\Http\Controllers\Customer;

use App\Enums\AttendanceStatus;
use App\Enums\InvitationStatus;
use App\Http\Controllers\Controller;
use App\Models\InvitationComment;
use App\Models\InvitationGuest;
use App\Models\InvitationRsvp;
use App\Services\AnalyticsService;
use App\Services\PackageFeatureService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly PackageFeatureService $packageFeatureService,
        private readonly AnalyticsService $analyticsService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $invitations = $user->invitations()
            ->with(['template:id,name', 'activeSubscription.package:id,name'])
            ->latest()
            ->get();

        $invitationIds = $invitations->pluck('id');

        $rsvpCounts = $invitationIds->isEmpty()
            ? collect()
            : InvitationRsvp::query()
                ->whereIn('invitation_id', $invitationIds)
                ->selectRaw('attendance_status, COUNT(*) as total')
                ->groupBy('attendance_status')
                ->pluck('total', 'attendance_status');

        $visitorStats = $this->analyticsService->getCustomerLifetimeVisitorStats($user);

        $stats = [
            'total_invitations' => $invitations->count(),
            'page_views' => $visitorStats['page_views'],
            'unique_visitors' => $visitorStats['unique_visitors'],
            'draft_invitations' => $invitations->where('status', InvitationStatus::Draft)->count(),
            'published_invitations' => $invitations->where('status', InvitationStatus::Published)->count(),
            'max_invitations' => $this->packageFeatureService->getUserMaxInvitations($user),
            'total_guests' => $invitationIds->isEmpty()
                ? 0
                : InvitationGuest::query()->whereIn('invitation_id', $invitationIds)->count(),
            'rsvp_attending' => (int) ($rsvpCounts[AttendanceStatus::Attending->value] ?? 0),
            'rsvp_not_attending' => (int) ($rsvpCounts[AttendanceStatus::NotAttending->value] ?? 0),
            'total_comments' => $invitationIds->isEmpty()
                ? 0
                : InvitationComment::query()->whereIn('invitation_id', $invitationIds)->count(),
        ];

        return view('customer.dashboard', [
            'invitations' => $invitations,
            'stats' => $stats,
        ]);
    }
}

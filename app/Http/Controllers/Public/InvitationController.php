<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\GuestService;
use App\Services\InvitationRenderService;
use App\Services\PublicInvitationResolver;
use App\Services\VisitTrackingService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;
use Throwable;

class InvitationController extends Controller
{
    public function __construct(
        private readonly PublicInvitationResolver $publicInvitationResolver,
        private readonly InvitationRenderService $invitationRenderService,
        private readonly GuestService $guestService,
        private readonly VisitTrackingService $visitTrackingService
    ) {}

    public function show(Request $request, string $slug): View|Response
    {
        $invitation = $this->publicInvitationResolver->findOrFail($slug);

        $guest = $this->guestService->findByTokenForInvitation(
            $invitation,
            (string) $request->query('to', '')
        );

        $this->trackVisit($request, $invitation);

        return $this->invitationRenderService->render($invitation, false, $guest);
    }

    private function trackVisit(Request $request, Invitation $invitation): void
    {
        $cookieName = (string) config('analytics.cookie_name', 'di_visitor');
        $lifetimeMinutes = max(60, (int) config('analytics.cookie_lifetime_minutes', 525600));

        try {
            $token = $this->visitTrackingService->record(
                $invitation,
                $request->cookie($cookieName)
            );

            Cookie::queue($cookieName, $token, $lifetimeMinutes);
        } catch (Throwable $exception) {
            // Kegagalan pencatatan analytics tidak boleh menggagalkan halaman publik.
            report($exception);
        }
    }
}

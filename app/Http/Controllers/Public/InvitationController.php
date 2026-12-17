<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\GuestService;
use App\Services\InvitationRenderService;
use App\Services\PublicInvitationResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function __construct(
        private readonly PublicInvitationResolver $publicInvitationResolver,
        private readonly InvitationRenderService $invitationRenderService,
        private readonly GuestService $guestService
    ) {}

    public function show(Request $request, string $slug): View|Response
    {
        $invitation = $this->publicInvitationResolver->findOrFail($slug);

        $guest = $this->guestService->findByTokenForInvitation(
            $invitation,
            (string) $request->query('to', '')
        );

        return $this->invitationRenderService->render($invitation, false, $guest);
    }
}

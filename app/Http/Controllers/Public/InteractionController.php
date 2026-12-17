<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreGuestbookRequest;
use App\Http\Requests\Public\StoreRsvpRequest;
use App\Models\Invitation;
use App\Services\GuestbookService;
use App\Services\GuestService;
use App\Services\PackageFeatureService;
use App\Services\PublicInvitationResolver;
use App\Services\RsvpService;
use Illuminate\Http\RedirectResponse;

class InteractionController extends Controller
{
    public function __construct(
        private readonly PublicInvitationResolver $publicInvitationResolver,
        private readonly PackageFeatureService $packageFeatureService,
        private readonly GuestService $guestService,
        private readonly RsvpService $rsvpService,
        private readonly GuestbookService $guestbookService
    ) {}

    public function storeRsvp(StoreRsvpRequest $request, string $slug): RedirectResponse
    {
        $invitation = $this->publicInvitationResolver->findOrFail($slug);

        $this->ensureRsvpEnabled($invitation);

        $validated = $request->validated();
        $guest = $this->guestService->resolveOptionalGuest(
            $invitation,
            $validated['guest_token'] ?? null,
            'rsvp'
        );

        $this->rsvpService->submit($invitation, $validated, $guest);

        return $this->redirectToInvitation(
            $invitation,
            $validated['guest_token'] ?? null,
            'rsvp',
            'Terima kasih, konfirmasi kehadiran Anda telah tersimpan.'
        );
    }

    public function storeGuestbook(StoreGuestbookRequest $request, string $slug): RedirectResponse
    {
        $invitation = $this->publicInvitationResolver->findOrFail($slug);

        $this->ensureGuestbookEnabled($invitation);

        $validated = $request->validated();
        $guest = $this->guestService->resolveOptionalGuest(
            $invitation,
            $validated['guest_token'] ?? null,
            'guestbook'
        );

        $this->guestbookService->submit($invitation, $validated, $guest);

        return $this->redirectToInvitation(
            $invitation,
            $validated['guest_token'] ?? null,
            'guestbook',
            'Ucapan Anda telah dikirim dan akan tampil setelah dimoderasi oleh pemilik undangan.'
        );
    }

    private function ensureRsvpEnabled(Invitation $invitation): void
    {
        $settingsAllow = $invitation->settings?->show_rsvp ?? true;
        $featureEnabled = $this->packageFeatureService->hasFeature($invitation, 'rsvp');

        abort_unless($settingsAllow && $featureEnabled, 403, 'Fitur RSVP tidak tersedia untuk undangan ini.');
    }

    private function ensureGuestbookEnabled(Invitation $invitation): void
    {
        $settingsAllow = $invitation->settings?->show_comments ?? true;
        $featureEnabled = $this->packageFeatureService->hasFeature($invitation, 'guestbook');

        abort_unless($settingsAllow && $featureEnabled, 403, 'Fitur ucapan tidak tersedia untuk undangan ini.');
    }

    private function redirectToInvitation(
        Invitation $invitation,
        ?string $guestToken,
        string $fragment,
        string $message
    ): RedirectResponse {
        $params = ['slug' => $invitation->slug];

        if ($guestToken !== null && trim($guestToken) !== '') {
            $params['to'] = trim($guestToken);
        }

        return redirect()
            ->to(route('public.invitation.show', $params).'#'.$fragment)
            ->with('success', $message);
    }
}

<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ImportGuestsRequest;
use App\Http\Requests\Customer\StoreGuestRequest;
use App\Http\Requests\Customer\UpdateGuestRequest;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Services\GuestService;
use App\Services\PackageFeatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuestController extends Controller
{
    public function __construct(
        private readonly GuestService $guestService,
        private readonly PackageFeatureService $packageFeatureService
    ) {}

    public function index(Request $request, Invitation $invitation): View
    {
        Gate::authorize('update', $invitation);

        $search = trim((string) $request->query('search', ''));
        $guests = $this->guestService->paginateForInvitation($invitation, $search);
        $features = $this->packageFeatureService->resolveInvitationFeatures($invitation);
        $maxGuests = $this->packageFeatureService->getLimit($invitation, 'max_guests', 25);
        $guestCount = $invitation->guests()->count();

        return view('customer.invitations.guests.index', [
            'invitation' => $invitation,
            'guests' => $guests,
            'search' => $search,
            'features' => $features,
            'maxGuests' => $maxGuests,
            'guestCount' => $guestCount,
        ]);
    }

    public function store(StoreGuestRequest $request, Invitation $invitation): RedirectResponse
    {
        $this->guestService->createGuest($invitation, $request->validated());

        return redirect()->route('customer.invitations.guests.index', $invitation)
            ->with('success', 'Tamu berhasil ditambahkan.');
    }

    public function edit(Invitation $invitation, InvitationGuest $guest): View
    {
        Gate::authorize('update', $invitation);
        $this->ensureGuestBelongsToInvitation($invitation, $guest);

        return view('customer.invitations.guests.edit', [
            'invitation' => $invitation,
            'guest' => $guest,
            'features' => $this->packageFeatureService->resolveInvitationFeatures($invitation),
        ]);
    }

    public function update(UpdateGuestRequest $request, Invitation $invitation, InvitationGuest $guest): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        $this->ensureGuestBelongsToInvitation($invitation, $guest);

        $this->guestService->updateGuest($guest, $request->validated());

        return redirect()->route('customer.invitations.guests.index', $invitation)
            ->with('success', 'Data tamu berhasil diperbarui.');
    }

    public function destroy(Invitation $invitation, InvitationGuest $guest): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        $this->ensureGuestBelongsToInvitation($invitation, $guest);

        $this->guestService->deleteGuest($guest);

        return redirect()->route('customer.invitations.guests.index', $invitation)
            ->with('success', 'Tamu berhasil dihapus.');
    }

    public function import(ImportGuestsRequest $request, Invitation $invitation): RedirectResponse
    {
        $imported = $this->guestService->importFromCsv($invitation, $request->file('file'));

        return redirect()->route('customer.invitations.guests.index', $invitation)
            ->with('success', "{$imported} tamu berhasil diimpor dari CSV.");
    }

    public function export(Invitation $invitation): StreamedResponse
    {
        Gate::authorize('update', $invitation);

        return $this->guestService->exportCsv($invitation);
    }

    public function qr(Invitation $invitation, InvitationGuest $guest): Response
    {
        Gate::authorize('update', $invitation);
        $this->ensureGuestBelongsToInvitation($invitation, $guest);

        if (! $this->packageFeatureService->hasFeature($invitation, 'qr_code')) {
            abort(403, 'QR Code tidak tersedia pada paket undangan ini.');
        }

        $svg = $this->guestService->qrCodeSvg($invitation, $guest);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function ensureGuestBelongsToInvitation(Invitation $invitation, InvitationGuest $guest): void
    {
        abort_if($guest->invitation_id !== $invitation->id, 404);
    }
}

<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreAccountRequest;
use App\Http\Requests\Customer\StoreEventRequest;
use App\Http\Requests\Customer\StoreGalleryRequest;
use App\Http\Requests\Customer\StoreMusicRequest;
use App\Http\Requests\Customer\StoreStoryRequest;
use App\Http\Requests\Customer\UpdateCoupleRequest;
use App\Http\Requests\Customer\UpdateSectionSettingsRequest;
use App\Models\Invitation;
use App\Models\InvitationAccount;
use App\Models\InvitationEvent;
use App\Models\InvitationGallery;
use App\Models\InvitationStory;
use App\Services\InvitationService;
use App\Services\PackageFeatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvitationEditorController extends Controller
{
    public function __construct(
        private readonly InvitationService $invitationService,
        private readonly PackageFeatureService $packageFeatureService
    ) {}

    public function index(Request $request, Invitation $invitation): View
    {
        Gate::authorize('update', $invitation);

        $invitation->load([
            'couple',
            'events',
            'stories',
            'galleries',
            'settings',
            'music',
            'accounts',
        ]);

        $features = $this->packageFeatureService->resolveInvitationFeatures($invitation);
        $activeTab = $request->query('tab', 'couple');

        $completeness = [
            'couple' => $invitation->couple !== null,
            'events' => $invitation->events->isNotEmpty(),
            'stories' => $invitation->stories->isNotEmpty(),
            'galleries' => $invitation->galleries->isNotEmpty(),
            'settings' => $invitation->settings !== null,
        ];

        return view('customer.invitations.editor', compact('invitation', 'features', 'activeTab', 'completeness'));
    }

    public function updateCouple(UpdateCoupleRequest $request, Invitation $invitation): RedirectResponse
    {
        $this->invitationService->saveCouple(
            $invitation,
            $request->validated(),
            $request->file('groom_photo'),
            $request->file('bride_photo')
        );

        return redirect()->route('customer.invitations.editor', ['invitation' => $invitation, 'tab' => 'couple'])
            ->with('success', 'Data mempelai berhasil disimpan.');
    }

    public function storeEvent(StoreEventRequest $request, Invitation $invitation): RedirectResponse
    {
        $this->invitationService->addEvent($invitation, $request->validated());

        return redirect()->route('customer.invitations.editor', ['invitation' => $invitation, 'tab' => 'events'])
            ->with('success', 'Acara berhasil ditambahkan.');
    }

    public function destroyEvent(Invitation $invitation, InvitationEvent $event): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        abort_if($event->invitation_id !== $invitation->id, 404);

        $event->delete();

        return redirect()->route('customer.invitations.editor', ['invitation' => $invitation, 'tab' => 'events'])
            ->with('success', 'Acara berhasil dihapus.');
    }

    public function storeStory(StoreStoryRequest $request, Invitation $invitation): RedirectResponse
    {
        $this->invitationService->addStory($invitation, $request->validated());

        return redirect()->route('customer.invitations.editor', ['invitation' => $invitation, 'tab' => 'stories'])
            ->with('success', 'Love story berhasil ditambahkan.');
    }

    public function destroyStory(Invitation $invitation, InvitationStory $story): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        abort_if($story->invitation_id !== $invitation->id, 404);

        $story->delete();

        return redirect()->route('customer.invitations.editor', ['invitation' => $invitation, 'tab' => 'stories'])
            ->with('success', 'Love story berhasil dihapus.');
    }

    public function storeGallery(StoreGalleryRequest $request, Invitation $invitation): RedirectResponse
    {
        $this->invitationService->addGallery(
            $invitation,
            $request->file('image'),
            $request->input('caption'),
            (int) $request->input('sort_order', 0)
        );

        return redirect()->route('customer.invitations.editor', ['invitation' => $invitation, 'tab' => 'gallery'])
            ->with('success', 'Foto galeri berhasil diunggah.');
    }

    public function destroyGallery(Invitation $invitation, InvitationGallery $gallery): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        abort_if($gallery->invitation_id !== $invitation->id, 404);

        $this->invitationService->deleteGallery($gallery);

        return redirect()->route('customer.invitations.editor', ['invitation' => $invitation, 'tab' => 'gallery'])
            ->with('success', 'Foto galeri berhasil dihapus.');
    }

    public function saveMusic(StoreMusicRequest $request, Invitation $invitation): RedirectResponse
    {
        $this->invitationService->saveMusic(
            $invitation,
            $request->string('title')->toString(),
            $request->file('file'),
            $request->boolean('is_active')
        );

        return redirect()->route('customer.invitations.editor', ['invitation' => $invitation, 'tab' => 'music'])
            ->with('success', 'Pengaturan musik berhasil disimpan.');
    }

    public function storeAccount(StoreAccountRequest $request, Invitation $invitation): RedirectResponse
    {
        $this->invitationService->addAccount($invitation, $request->validated());

        return redirect()->route('customer.invitations.editor', ['invitation' => $invitation, 'tab' => 'gift'])
            ->with('success', 'Rekening digital gift berhasil ditambahkan.');
    }

    public function destroyAccount(Invitation $invitation, InvitationAccount $account): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        abort_if($account->invitation_id !== $invitation->id, 404);

        $account->delete();

        return redirect()->route('customer.invitations.editor', ['invitation' => $invitation, 'tab' => 'gift'])
            ->with('success', 'Rekening digital gift berhasil dihapus.');
    }

    public function updateSettings(UpdateSectionSettingsRequest $request, Invitation $invitation): RedirectResponse
    {
        $this->invitationService->saveSectionSettings(
            $invitation,
            $request->validated(),
            $request->file('cover_photo')
        );

        return redirect()->route('customer.invitations.editor', ['invitation' => $invitation, 'tab' => 'settings'])
            ->with('success', 'Pengaturan section berhasil disimpan.');
    }
}

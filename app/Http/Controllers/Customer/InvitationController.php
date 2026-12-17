<?php

namespace App\Http\Controllers\Customer;

use App\Enums\InvitationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreInvitationRequest;
use App\Http\Requests\Customer\UpdateInvitationRequest;
use App\Models\Invitation;
use App\Models\Template;
use App\Services\InvitationPublishService;
use App\Services\InvitationRenderService;
use App\Services\InvitationService;
use App\Services\PackageFeatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function __construct(
        private readonly InvitationService $invitationService,
        private readonly PackageFeatureService $packageFeatureService,
        private readonly InvitationRenderService $invitationRenderService,
        private readonly InvitationPublishService $invitationPublishService
    ) {}

    public function index(Request $request): View
    {
        $invitations = $request->user()
            ->invitations()
            ->with(['template:id,name', 'activeSubscription.package:id,name'])
            ->latest()
            ->paginate(10);

        return view('customer.invitations.index', compact('invitations'));
    }

    public function templates(): View
    {
        $templates = Template::query()
            ->with(['category:id,name', 'minimumPackage:id,name,price'])
            ->where('status', 'active')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->paginate(12);

        return view('customer.templates.index', compact('templates'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Invitation::class);

        $templates = Template::query()
            ->with(['category:id,name', 'minimumPackage:id,name,price'])
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->get();

        $selectedTemplateId = $request->query('template_id');

        return view('customer.invitations.create', [
            'templates' => $templates,
            'selectedTemplateId' => $selectedTemplateId,
            'maxInvitations' => $this->packageFeatureService->getUserMaxInvitations($request->user()),
            'currentCount' => $request->user()->invitations()->count(),
        ]);
    }

    public function store(StoreInvitationRequest $request): RedirectResponse
    {
        Gate::authorize('create', Invitation::class);

        $invitation = $this->invitationService->createInvitation(
            $request->user(),
            $request->validated()
        );

        return redirect()->route('customer.invitations.show', $invitation)
            ->with('success', 'Draft undangan berhasil dibuat.');
    }

    public function show(Invitation $invitation): View
    {
        Gate::authorize('view', $invitation);

        $invitation->load([
            'template.category',
            'activeSubscription.package',
            'couple',
            'events',
            'subscriptions' => fn ($query) => $query->with(['package', 'latestLog'])->latest('id'),
        ]);

        $publishErrors = $invitation->status === InvitationStatus::Draft
            ? $this->invitationPublishService->missingRequirements($invitation)
            : [];

        return view('customer.invitations.show', [
            'invitation' => $invitation,
            'features' => $this->packageFeatureService->resolveInvitationFeatures($invitation),
            'publishErrors' => $publishErrors,
        ]);
    }

    public function edit(Invitation $invitation): View
    {
        Gate::authorize('update', $invitation);

        $templates = Template::query()
            ->with(['category:id,name', 'minimumPackage:id,name,price'])
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->get();

        return view('customer.invitations.edit', compact('invitation', 'templates'));
    }

    public function update(UpdateInvitationRequest $request, Invitation $invitation): RedirectResponse
    {
        $this->invitationService->updateBasicInfo($invitation, $request->validated());

        return redirect()->route('customer.invitations.show', $invitation)
            ->with('success', 'Informasi dasar undangan berhasil diperbarui.');
    }

    public function preview(Invitation $invitation): View
    {
        Gate::authorize('preview', $invitation);

        return $this->invitationRenderService->render($invitation, true);
    }

    public function publish(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('publish', $invitation);

        $this->invitationPublishService->publish($invitation);

        return redirect()->route('customer.invitations.show', $invitation)
            ->with('success', 'Undangan berhasil dipublikasikan.');
    }

    public function unpublish(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('unpublish', $invitation);

        $this->invitationPublishService->unpublish($invitation);

        return redirect()->route('customer.invitations.show', $invitation)
            ->with('success', 'Undangan berhasil diubah kembali menjadi draft.');
    }

    public function destroy(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('delete', $invitation);

        $invitation->delete();

        return redirect()->route('customer.invitations.index')
            ->with('success', 'Draft undangan berhasil dihapus.');
    }
}

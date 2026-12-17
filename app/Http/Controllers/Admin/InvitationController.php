<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\InvitationPublishService;
use App\Services\InvitationRenderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function __construct(
        private readonly InvitationRenderService $invitationRenderService,
        private readonly InvitationPublishService $invitationPublishService
    ) {}

    public function preview(Invitation $invitation): View
    {
        Gate::authorize('preview', $invitation);

        return $this->invitationRenderService->render($invitation, true);
    }

    public function suspend(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('suspend', $invitation);

        $this->invitationPublishService->suspend($invitation);

        return back()->with('success', 'Undangan berhasil ditangguhkan.');
    }

    public function expire(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('expire', $invitation);

        $this->invitationPublishService->expire($invitation);

        return back()->with('success', 'Undangan berhasil diubah menjadi expired.');
    }
}

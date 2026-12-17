<?php

namespace App\Services;

use App\Enums\CommentStatus;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use Illuminate\View\View;

class InvitationRenderService
{
    public function __construct(
        private readonly TemplateResolver $templateResolver,
        private readonly PackageFeatureService $packageFeatureService
    ) {}

    public function render(
        Invitation $invitation,
        bool $isPreview = false,
        ?InvitationGuest $guest = null
    ): View {
        $invitation->load([
            'template',
            'couple',
            'events',
            'stories',
            'galleries',
            'settings',
            'music' => fn ($query) => $query->where('is_active', true),
            'accounts' => fn ($query) => $query->where('is_active', true),
            'comments' => fn ($query) => $query
                ->where('status', CommentStatus::Approved->value)
                ->latest(),
        ]);

        $viewPath = $this->templateResolver->resolve($invitation->template);
        $features = $this->packageFeatureService->resolveInvitationFeatures($invitation);

        return view($viewPath, [
            'invitation' => $invitation,
            'template' => $invitation->template,
            'features' => $features,
            'guest' => $guest,
            'isPreview' => $isPreview,
        ]);
    }
}

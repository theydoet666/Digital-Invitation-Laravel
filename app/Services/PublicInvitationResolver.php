<?php

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use InvalidArgumentException;

class PublicInvitationResolver
{
    public function __construct(
        private readonly TemplateResolver $templateResolver
    ) {}

    public function findAvailableBySlug(string $slug): ?Invitation
    {
        if (
            strlen($slug) > 100
            || ! InvitationService::isValidSlugFormat($slug)
            || InvitationService::isReservedSlugValue($slug)
        ) {
            return null;
        }

        $invitation = Invitation::query()
            ->with(['template', 'settings'])
            ->where('slug', $slug)
            ->where('status', InvitationStatus::Published->value)
            ->where(function ($query) {
                $query->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            })
            ->first();

        if (! $invitation || ! $invitation->template || $invitation->template->status !== 'active') {
            return null;
        }

        try {
            $this->templateResolver->resolve($invitation->template);
        } catch (InvalidArgumentException) {
            return null;
        }

        return $invitation;
    }

    public function findOrFail(string $slug): Invitation
    {
        $invitation = $this->findAvailableBySlug($slug);

        abort_if($invitation === null, 404);

        return $invitation;
    }
}

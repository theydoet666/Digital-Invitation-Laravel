<?php

namespace App\Policies;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\User;

class InvitationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isCustomer() || $user->isAdmin();
    }

    public function view(User $user, Invitation $invitation): bool
    {
        return $user->isAdmin() || $invitation->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isCustomer();
    }

    public function update(User $user, Invitation $invitation): bool
    {
        return $invitation->user_id === $user->id;
    }

    public function delete(User $user, Invitation $invitation): bool
    {
        return $invitation->user_id === $user->id
            && $invitation->status === InvitationStatus::Draft;
    }

    public function preview(User $user, Invitation $invitation): bool
    {
        return $user->isAdmin() || $invitation->user_id === $user->id;
    }
}

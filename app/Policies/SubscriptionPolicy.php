<?php

namespace App\Policies;

use App\Models\Subscription;
use App\Models\User;

class SubscriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isCustomer();
    }

    public function view(User $user, Subscription $subscription): bool
    {
        return $user->isAdmin()
            || ($user->isCustomer() && $subscription->user_id === $user->id);
    }

    public function cancel(User $user, Subscription $subscription): bool
    {
        return $user->isAdmin();
    }
}

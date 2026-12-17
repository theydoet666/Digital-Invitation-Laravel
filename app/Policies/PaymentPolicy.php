<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Payment $payment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->isCustomer()) {
            return false;
        }

        $payment->loadMissing('order');

        return $payment->order !== null && $payment->order->user_id === $user->id;
    }

    public function downloadProof(User $user, Payment $payment): bool
    {
        return $this->view($user, $payment);
    }

    public function verify(User $user, Payment $payment): bool
    {
        return $user->isAdmin();
    }

    public function reject(User $user, Payment $payment): bool
    {
        return $user->isAdmin();
    }
}

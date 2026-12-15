<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->isAdmin();
    }

    public function update(User $actor, User $target): bool
    {
        if (! $actor->isAdmin()) {
            return false;
        }

        // Admin biasa tidak boleh mengubah akun Super Admin.
        if ($target->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return false;
        }

        return true;
    }

    public function toggleStatus(User $actor, User $target): bool
    {
        if (! $this->update($actor, $target)) {
            return false;
        }

        // Mencegah menonaktifkan akun sendiri.
        return $actor->id !== $target->id;
    }

    public function assignRole(User $actor, UserRole $newRole): bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }

        // Admin biasa hanya boleh mengelola role customer/admin, tidak boleh mengangkat ke super_admin.
        return $newRole !== UserRole::SuperAdmin;
    }
}

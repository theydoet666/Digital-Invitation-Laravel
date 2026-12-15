<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) $request->query('q', ''));
        $role = $request->query('role');
        $status = $request->query('status');

        $users = User::query()
            ->withCount(['invitations', 'orders'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($role, fn ($query) => $query->where('role', $role))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'selectedRole' => $role,
            'selectedStatus' => $status,
            'roles' => UserRole::cases(),
            'statuses' => UserStatus::cases(),
        ]);
    }

    public function show(User $user): View
    {
        Gate::authorize('view', $user);

        $invitations = $user->invitations()
            ->with('template:id,name')
            ->latest()
            ->paginate(10, ['*'], 'invitations_page');

        $orders = $user->orders()
            ->with(['package:id,name', 'invitation:id,title,slug'])
            ->latest()
            ->paginate(10, ['*'], 'orders_page');

        return view('admin.users.show', compact('user', 'invitations', 'orders'));
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        $availableRoles = auth()->user()->isSuperAdmin()
            ? UserRole::cases()
            : [UserRole::Admin, UserRole::Customer];

        return view('admin.users.edit', [
            'user' => $user,
            'roles' => $availableRoles,
            'statuses' => UserStatus::cases(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $newRole = UserRole::from($request->string('role')->toString());
        $newStatus = UserStatus::from($request->string('status')->toString());

        Gate::authorize('assignRole', [User::class, $newRole]);

        if ($user->id === $request->user()->id && $newStatus !== UserStatus::Active) {
            return back()->withErrors(['status' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        $user->update([
            'name' => $request->string('name')->trim()->toString(),
            'email' => $request->string('email')->lower()->trim()->toString(),
            'phone' => $request->filled('phone') ? $request->string('phone')->trim()->toString() : null,
            'role' => $newRole,
            'status' => $newStatus,
        ]);

        return redirect()->route('admin.users.show', $user)
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('toggleStatus', $user);

        $newStatus = $user->status === UserStatus::Active
            ? UserStatus::Inactive
            : UserStatus::Active;

        $user->update(['status' => $newStatus]);

        return back()->with('success', "Status akun {$user->name} diubah menjadi {$newStatus->value}.");
    }
}

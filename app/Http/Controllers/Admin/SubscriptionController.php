<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelSubscriptionRequest;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Subscription::class);

        $statusFilter = $request->query('status');
        if (! is_string($statusFilter) || SubscriptionStatus::tryFrom($statusFilter) === null) {
            $statusFilter = null;
        }

        $search = trim((string) $request->query('q', ''));

        $subscriptions = Subscription::query()
            ->with([
                'user:id,name,email',
                'invitation:id,title,slug',
                'package:id,name',
                'latestLog',
            ])
            ->when($statusFilter, fn ($query) => $query->where('status', $statusFilter))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->whereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })->orWhereHas('invitation', function ($invitationQuery) use ($search) {
                        $invitationQuery->where('title', 'like', "%{$search}%")
                            ->orWhere('slug', 'like', "%{$search}%");
                    })->orWhereHas('package', function ($packageQuery) use ($search) {
                        $packageQuery->where('name', 'like', "%{$search}%");
                    });
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.subscriptions.index', [
            'subscriptions' => $subscriptions,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'statuses' => SubscriptionStatus::cases(),
        ]);
    }

    public function show(Subscription $subscription): View
    {
        Gate::authorize('view', $subscription);

        $subscription->load([
            'user',
            'invitation.template',
            'package',
            'logs' => fn ($query) => $query->with('user:id,name')->latest('id'),
        ]);

        return view('admin.subscriptions.show', compact('subscription'));
    }

    public function cancel(CancelSubscriptionRequest $request, Subscription $subscription): RedirectResponse
    {
        Gate::authorize('cancel', $subscription);

        $this->subscriptionService->cancel(
            $subscription,
            $request->user(),
            $request->string('reason')->toString()
        );

        return redirect()->route('admin.subscriptions.show', $subscription)
            ->with('success', 'Subscription berhasil dibatalkan. Akses publik undangan terkait telah dihentikan.');
    }
}

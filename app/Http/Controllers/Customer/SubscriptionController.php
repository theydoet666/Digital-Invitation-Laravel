<?php

namespace App\Http\Controllers\Customer;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Subscription::class);

        $statusFilter = $request->query('status');
        if (! is_string($statusFilter) || SubscriptionStatus::tryFrom($statusFilter) === null) {
            $statusFilter = null;
        }

        $subscriptions = $request->user()
            ->subscriptions()
            ->with([
                'invitation:id,title,slug',
                'package:id,name',
                'latestLog',
            ])
            ->when($statusFilter, fn ($query) => $query->where('status', $statusFilter))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('customer.subscriptions.index', [
            'subscriptions' => $subscriptions,
            'statusFilter' => $statusFilter,
            'statuses' => SubscriptionStatus::cases(),
        ]);
    }

    public function show(Subscription $subscription): View
    {
        Gate::authorize('view', $subscription);

        $subscription->load([
            'invitation.template',
            'package',
            'logs' => fn ($query) => $query->latest('id'),
        ]);

        return view('customer.subscriptions.show', compact('subscription'));
    }
}

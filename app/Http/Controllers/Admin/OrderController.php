<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Order::class);

        $statusFilter = $request->query('status');
        if (! is_string($statusFilter) || OrderStatus::tryFrom($statusFilter) === null) {
            $statusFilter = null;
        }

        $search = trim((string) $request->query('q', ''));

        $orders = Order::query()
            ->with([
                'user:id,name,email',
                'package:id,name',
                'invitation:id,title,slug',
                'payments' => fn ($query) => $query->latest(),
            ])
            ->when($statusFilter, fn ($query) => $query->where('status', $statusFilter))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        })
                        ->orWhereHas('invitation', function ($invitationQuery) use ($search) {
                            $invitationQuery->where('title', 'like', "%{$search}%")
                                ->orWhere('slug', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load([
            'user',
            'invitation.template',
            'package',
            'payments' => fn ($query) => $query->with('verifier:id,name')->latest(),
        ]);

        return view('admin.orders.show', compact('order'));
    }
}

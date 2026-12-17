<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CreateOrderRequest;
use App\Http\Requests\Customer\StoreManualPaymentRequest;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly PaymentService $paymentService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->orderService->expireOverdueOrders($user->id);

        $statusFilter = $request->query('status');
        if (! is_string($statusFilter) || OrderStatus::tryFrom($statusFilter) === null) {
            $statusFilter = null;
        }

        $orders = $user->orders()
            ->with([
                'package:id,name,slug',
                'invitation:id,title,slug',
                'payments' => fn ($query) => $query->latest(),
            ])
            ->when($statusFilter, fn ($query) => $query->where('status', $statusFilter))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('customer.orders.index', [
            'orders' => $orders,
            'statusFilter' => $statusFilter,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        $invitations = $user->invitations()
            ->latest()
            ->get(['id', 'title', 'slug', 'status']);

        $packages = Package::query()
            ->with('features')
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('price')
            ->get();

        $selectedInvitationId = $request->integer('invitation_id') ?: null;
        if ($selectedInvitationId && ! $invitations->contains('id', $selectedInvitationId)) {
            $selectedInvitationId = null;
        }

        return view('customer.orders.create', [
            'invitations' => $invitations,
            'packages' => $packages,
            'selectedInvitationId' => $selectedInvitationId,
            'manualTransferAccount' => $this->paymentService->manualTransferAccount(),
        ]);
    }

    public function store(CreateOrderRequest $request): RedirectResponse
    {
        $order = $this->orderService->createOrder($request->user(), $request->validated());

        return redirect()->route('customer.orders.show', $order)
            ->with('success', 'Order berhasil dibuat. Silakan transfer sesuai total dan unggah bukti pembayaran.');
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order = $this->orderService->expireIfOverdue($order);
        $order->load([
            'package',
            'invitation.template',
            'payments' => fn ($query) => $query->with('verifier:id,name')->latest(),
        ]);

        $hasActivePayment = $order->payments->contains(
            fn (Payment $payment): bool => in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::Submitted], true)
        );

        $isPayableStatus = in_array($order->status, [OrderStatus::Pending, OrderStatus::AwaitingPayment], true);
        $canSubmitPayment = $isPayableStatus
            && ! $hasActivePayment
            && ($order->expires_at === null || $order->expires_at->isFuture());

        $canCancel = $isPayableStatus && ! $hasActivePayment;

        $latestRejectedPayment = $order->payments->first(
            fn (Payment $payment): bool => $payment->status === PaymentStatus::Rejected
        );

        $activeSubscription = $order->status === OrderStatus::Paid && $order->invitation
            ? $order->invitation->activeSubscription()->with('package')->first()
            : null;

        return view('customer.orders.show', [
            'order' => $order,
            'transferAccount' => $this->paymentService->manualTransferAccount(),
            'canSubmitPayment' => $canSubmitPayment,
            'canCancel' => $canCancel,
            'latestRejectedPayment' => $latestRejectedPayment,
            'activeSubscription' => $activeSubscription,
        ]);
    }

    public function storePayment(StoreManualPaymentRequest $request, Order $order): RedirectResponse
    {
        $this->paymentService->submitManualTransfer($order, $request->file('proof'), $request->user());

        return redirect()->route('customer.orders.show', $order)
            ->with('success', 'Bukti pembayaran berhasil diunggah dan menunggu verifikasi admin.');
    }

    public function proof(Order $order, Payment $payment): StreamedResponse
    {
        Gate::authorize('view', $order);
        abort_if($payment->order_id !== $order->id, 404);
        Gate::authorize('downloadProof', $payment);

        return $this->paymentService->proofDownload($payment);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('cancel', $order);

        $this->orderService->cancelOrder($order, $request->user());

        return redirect()->route('customer.orders.show', $order)
            ->with('success', 'Order berhasil dibatalkan.');
    }
}

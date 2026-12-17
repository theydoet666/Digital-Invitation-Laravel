<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectPaymentRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Payment::class);

        $statusFilter = $request->query('status');
        if (! is_string($statusFilter) || PaymentStatus::tryFrom($statusFilter) === null) {
            $statusFilter = null;
        }

        $search = trim((string) $request->query('q', ''));

        $payments = Payment::query()
            ->with([
                'order.user:id,name,email',
                'order.package:id,name',
                'order.invitation:id,title,slug',
                'verifier:id,name',
            ])
            ->when($statusFilter, fn ($query) => $query->where('status', $statusFilter))
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('order', function ($orderQuery) use ($search) {
                    $orderQuery->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        })
                        ->orWhereHas('invitation', function ($invitationQuery) use ($search) {
                            $invitationQuery->where('title', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'statuses' => PaymentStatus::cases(),
            'submittedCount' => Payment::query()->where('status', PaymentStatus::Submitted->value)->count(),
        ]);
    }

    public function show(Payment $payment): View
    {
        Gate::authorize('view', $payment);

        $payment->load([
            'order.user',
            'order.invitation',
            'order.package',
            'order.payments' => fn ($query) => $query->with('verifier:id,name')->latest(),
            'verifier:id,name',
        ]);

        return view('admin.payments.show', compact('payment'));
    }

    public function approve(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('verify', $payment);

        $this->paymentService->approve($payment, $request->user());

        return redirect()->route('admin.payments.show', $payment)
            ->with('success', 'Pembayaran disetujui. Order ditandai lunas dan subscription undangan diaktifkan.');
    }

    public function reject(RejectPaymentRequest $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('reject', $payment);

        $this->paymentService->reject(
            $payment,
            $request->user(),
            $request->string('rejection_reason')->toString()
        );

        return redirect()->route('admin.payments.show', $payment)
            ->with('success', 'Pembayaran ditolak. Alasan penolakan telah dicatat.');
    }

    public function proof(Payment $payment): StreamedResponse
    {
        Gate::authorize('downloadProof', $payment);

        return $this->paymentService->proofDownload($payment);
    }
}

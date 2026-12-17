<?php

namespace App\Services;

use App\Enums\GatewayTransactionStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Exceptions\UnsupportedGatewayOperationException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PaymentGateway\PaymentGatewayStatusMapper;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PaymentService
{
    public const MANUAL_METHOD = 'manual_transfer';

    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly PaymentGatewayStatusMapper $statusMapper
    ) {}

    /**
     * Rekening tujuan transfer manual dari konfigurasi aplikasi.
     *
     * @return array{bank_name: string, account_number: string, account_holder: string, notes: string|null}|null
     */
    public function manualTransferAccount(): ?array
    {
        $config = (array) config('payment.manual_transfer', []);
        $bankName = trim((string) ($config['bank_name'] ?? ''));
        $accountNumber = trim((string) ($config['account_number'] ?? ''));
        $accountHolder = trim((string) ($config['account_holder'] ?? ''));

        if ($bankName === '' || $accountNumber === '' || $accountHolder === '') {
            return null;
        }

        $notes = trim((string) ($config['notes'] ?? ''));

        return [
            'bank_name' => $bankName,
            'account_number' => $accountNumber,
            'account_holder' => $accountHolder,
            'notes' => $notes !== '' ? $notes : null,
        ];
    }

    public function submitManualTransfer(Order $order, UploadedFile $proof, User $actor): Payment
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($order, $proof, $actor, &$storedPath) {
                $locked = Order::query()
                    ->whereKey($order->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->user_id !== $actor->id) {
                    throw new AuthorizationException('Anda tidak berwenang mengunggah bukti untuk order ini.');
                }

                if ($locked->status === OrderStatus::Paid) {
                    throw ValidationException::withMessages([
                        'proof' => 'Order ini sudah dibayar.',
                    ]);
                }

                if (! in_array($locked->status, [OrderStatus::Pending, OrderStatus::AwaitingPayment], true)) {
                    throw ValidationException::withMessages([
                        'proof' => 'Order tidak dapat dibayar karena statusnya '.$locked->status->value.'.',
                    ]);
                }

                if ($locked->expires_at !== null && $locked->expires_at->isPast()) {
                    throw ValidationException::withMessages([
                        'proof' => 'Batas waktu pembayaran order telah lewat. Silakan buat order baru.',
                    ]);
                }

                $hasActivePayment = $locked->payments()
                    ->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::Submitted->value])
                    ->exists();

                if ($hasActivePayment) {
                    throw ValidationException::withMessages([
                        'proof' => 'Masih ada bukti pembayaran yang menunggu verifikasi admin.',
                    ]);
                }

                $hasPaidPayment = $locked->payments()
                    ->where('status', PaymentStatus::Paid->value)
                    ->exists();

                if ($hasPaidPayment) {
                    throw ValidationException::withMessages([
                        'proof' => 'Order ini sudah memiliki pembayaran yang terverifikasi.',
                    ]);
                }

                $storedPath = $proof->store('payment-proofs/'.$locked->id, 'local');

                if (! is_string($storedPath) || $storedPath === '') {
                    throw ValidationException::withMessages([
                        'proof' => 'Gagal menyimpan bukti pembayaran.',
                    ]);
                }

                $payment = $locked->payments()->create([
                    'payment_method' => self::MANUAL_METHOD,
                    'amount' => $locked->total_amount,
                    'proof_path' => $storedPath,
                    'status' => PaymentStatus::Submitted,
                ]);

                Log::info('payment.submitted', [
                    'payment_id' => $payment->id,
                    'order_id' => $locked->id,
                    'order_number' => $locked->order_number,
                    'user_id' => $actor->id,
                    'amount' => $payment->amount,
                ]);

                return $payment->fresh();
            });
        } catch (Throwable $exception) {
            if (is_string($storedPath) && $storedPath !== '') {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function approve(Payment $payment, User $admin): Payment
    {
        return DB::transaction(function () use ($payment, $admin) {
            $lockedPayment = Payment::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $order = Order::query()
                ->whereKey($lockedPayment->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== PaymentStatus::Submitted) {
                throw ValidationException::withMessages([
                    'payment' => 'Hanya pembayaran berstatus submitted yang dapat diverifikasi.',
                ]);
            }

            if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::AwaitingPayment], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'Order tidak berada pada status yang menunggu pembayaran.',
                ]);
            }

            $otherPaidPaymentExists = $order->payments()
                ->where('status', PaymentStatus::Paid->value)
                ->whereKeyNot($lockedPayment->id)
                ->exists();

            if ($otherPaidPaymentExists) {
                throw ValidationException::withMessages([
                    'payment' => 'Order ini sudah memiliki pembayaran lain yang terverifikasi.',
                ]);
            }

            $verifiedAt = now();

            $lockedPayment->update([
                'status' => PaymentStatus::Paid,
                'paid_at' => $verifiedAt,
                'verified_by' => $admin->id,
                'verified_at' => $verifiedAt,
                'rejection_reason' => null,
            ]);

            $order->update(['status' => OrderStatus::Paid]);

            $subscription = $this->subscriptionService->activateForOrder($order, $admin, $lockedPayment);

            Log::info('payment.approved', [
                'payment_id' => $lockedPayment->id,
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'verified_by' => $admin->id,
                'subscription_id' => $subscription->id,
            ]);

            return $lockedPayment->fresh(['order', 'verifier']);
        });
    }

    public function reject(Payment $payment, User $admin, string $reason): Payment
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($payment, $admin, $reason) {
            $lockedPayment = Payment::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== PaymentStatus::Submitted) {
                throw ValidationException::withMessages([
                    'payment' => 'Hanya pembayaran berstatus submitted yang dapat ditolak.',
                ]);
            }

            $lockedPayment->update([
                'status' => PaymentStatus::Rejected,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'rejection_reason' => $reason,
            ]);

            Log::info('payment.rejected', [
                'payment_id' => $lockedPayment->id,
                'order_id' => $lockedPayment->order_id,
                'verified_by' => $admin->id,
                'rejection_reason' => $reason,
            ]);

            return $lockedPayment->fresh(['order', 'verifier']);
        });
    }

    /**
     * Mulai pembayaran melalui payment gateway (bukan transfer manual).
     *
     * Pembuatan transaksi TIDAK pernah mengaktifkan subscription. Aktivasi hanya
     * terjadi setelah webhook terverifikasi atau pengecekan status server-side.
     */
    public function initiateGatewayPayment(Order $order, PaymentProvider $provider, User $actor): Payment
    {
        if (! $provider->is_active) {
            throw ValidationException::withMessages([
                'payment_provider' => 'Payment provider tidak aktif.',
            ]);
        }

        $gateway = $this->gatewayManager->forProvider($provider);

        return DB::transaction(function () use ($order, $provider, $actor, $gateway) {
            $locked = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $actor->isAdmin() && $locked->user_id !== $actor->id) {
                throw new AuthorizationException('Anda tidak berwenang membuat pembayaran untuk order ini.');
            }

            if ($locked->status === OrderStatus::Paid) {
                throw ValidationException::withMessages([
                    'payment' => 'Order ini sudah dibayar.',
                ]);
            }

            if (! in_array($locked->status, [OrderStatus::Pending, OrderStatus::AwaitingPayment], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'Order tidak dapat dibayar karena statusnya '.$locked->status->value.'.',
                ]);
            }

            if ($locked->expires_at !== null && $locked->expires_at->isPast()) {
                throw ValidationException::withMessages([
                    'payment' => 'Batas waktu pembayaran order telah lewat. Silakan buat order baru.',
                ]);
            }

            $hasActivePayment = $locked->payments()
                ->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::Submitted->value])
                ->exists();

            if ($hasActivePayment) {
                throw ValidationException::withMessages([
                    'payment' => 'Masih ada pembayaran aktif yang belum selesai untuk order ini.',
                ]);
            }

            $hasPaidPayment = $locked->payments()
                ->where('status', PaymentStatus::Paid->value)
                ->exists();

            if ($hasPaidPayment) {
                throw ValidationException::withMessages([
                    'payment' => 'Order ini sudah memiliki pembayaran yang terverifikasi.',
                ]);
            }

            $activeSubscription = Subscription::query()
                ->where('invitation_id', $locked->invitation_id)
                ->where('status', SubscriptionStatus::Active->value)
                ->where(function ($query) {
                    $query->whereNull('end_at')->orWhere('end_at', '>', now());
                })
                ->lockForUpdate()
                ->first();

            if ($activeSubscription && $activeSubscription->end_at === null) {
                throw ValidationException::withMessages([
                    'payment' => 'Undangan ini masih memiliki subscription aktif tanpa batas waktu.',
                ]);
            }

            $payment = $locked->payments()->create([
                'payment_method' => $provider->code,
                'payment_provider_id' => $provider->id,
                'amount' => $locked->total_amount,
                'status' => PaymentStatus::Pending,
            ]);

            $transaction = $gateway->createTransaction($payment);

            if (trim($transaction->providerReference) === '') {
                throw ValidationException::withMessages([
                    'payment' => 'Payment gateway tidak mengembalikan referensi transaksi.',
                ]);
            }

            $payment->update([
                'provider_reference' => $transaction->providerReference,
            ]);

            Log::info('payment.gateway.initiated', [
                'payment_id' => $payment->id,
                'order_id' => $locked->id,
                'order_number' => $locked->order_number,
                'provider' => $provider->code,
                'provider_reference' => $transaction->providerReference,
                'amount' => $payment->amount,
                'actor_id' => $actor->id,
            ]);

            return $payment->fresh(['order', 'provider']);
        });
    }

    public function gatewayPaymentUrl(Payment $payment): ?string
    {
        $provider = $payment->provider;

        if (! $provider instanceof PaymentProvider) {
            return null;
        }

        return $this->gatewayManager->forProvider($provider)->paymentUrl($payment);
    }

    /**
     * Sinkronisasi status langsung ke API provider (server-to-server).
     */
    public function syncGatewayPaymentStatus(Payment $payment): Payment
    {
        $provider = $payment->provider;

        if (! $provider instanceof PaymentProvider) {
            throw ValidationException::withMessages([
                'payment' => 'Pembayaran ini bukan transaksi payment gateway.',
            ]);
        }

        $status = $this->gatewayManager->forProvider($provider)->checkStatus($payment);

        Log::info('payment.gateway.status_checked', [
            'payment_id' => $payment->id,
            'provider' => $provider->code,
            'gateway_status' => $status->value,
        ]);

        return $this->applyGatewayStatus($payment, $status, [
            'provider' => $provider->code,
            'source' => 'status_check',
        ]);
    }

    public function cancelGatewayPayment(Payment $payment, User $actor): Payment
    {
        return DB::transaction(function () use ($payment, $actor) {
            $lockedPayment = Payment::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $order = Order::query()
                ->whereKey($lockedPayment->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $actor->isAdmin() && $order->user_id !== $actor->id) {
                throw new AuthorizationException('Anda tidak berwenang membatalkan pembayaran ini.');
            }

            if ($lockedPayment->status !== PaymentStatus::Pending) {
                throw ValidationException::withMessages([
                    'payment' => 'Hanya pembayaran gateway berstatus pending yang dapat dibatalkan.',
                ]);
            }

            $provider = $lockedPayment->provider;

            if (! $provider instanceof PaymentProvider) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini bukan transaksi payment gateway.',
                ]);
            }

            $gateway = $this->gatewayManager->forProvider($provider);

            if (! $gateway->supportsCancel()) {
                throw new UnsupportedGatewayOperationException('Payment gateway tidak mendukung pembatalan transaksi.');
            }

            $status = $gateway->cancel($lockedPayment);

            $updated = $this->applyGatewayStatus($lockedPayment, $status, [
                'provider' => $provider->code,
                'source' => 'cancel',
                'actor_id' => $actor->id,
            ]);

            Log::info('payment.gateway.cancelled', [
                'payment_id' => $lockedPayment->id,
                'order_id' => $order->id,
                'provider' => $provider->code,
                'actor_id' => $actor->id,
            ]);

            return $updated;
        });
    }

    /**
     * Terapkan status gateway yang sudah terverifikasi ke payment/order/subscription.
     *
     * @param  array<string, mixed>  $context
     */
    public function applyGatewayStatus(Payment $payment, GatewayTransactionStatus $gatewayStatus, array $context = []): Payment
    {
        $safeContext = array_intersect_key($context, array_flip(['provider', 'event_id', 'source', 'actor_id']));
        $targetPaymentStatus = $this->statusMapper->toPaymentStatus($gatewayStatus);

        if ($targetPaymentStatus === null) {
            Log::info('payment.gateway.status_ignored', array_merge([
                'payment_id' => $payment->id,
                'gateway_status' => $gatewayStatus->value,
                'reason' => 'unknown_status',
            ], $safeContext));

            return $payment->fresh();
        }

        return DB::transaction(function () use ($payment, $gatewayStatus, $targetPaymentStatus, $safeContext) {
            $lockedPayment = Payment::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $order = Order::query()
                ->whereKey($lockedPayment->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentStatus = $lockedPayment->status;

            if ($currentStatus === PaymentStatus::Paid) {
                if ($targetPaymentStatus === PaymentStatus::Paid) {
                    Log::info('payment.gateway.status_ignored', array_merge([
                        'payment_id' => $lockedPayment->id,
                        'gateway_status' => $gatewayStatus->value,
                        'reason' => 'already_paid',
                    ], $safeContext));

                    return $lockedPayment->fresh();
                }

                if ($targetPaymentStatus === PaymentStatus::Refunded) {
                    $lockedPayment->update(['status' => PaymentStatus::Refunded]);
                    $order->update(['status' => OrderStatus::Refunded]);

                    Log::info('payment.gateway.refunded', array_merge([
                        'payment_id' => $lockedPayment->id,
                        'order_id' => $order->id,
                    ], $safeContext));

                    return $lockedPayment->fresh();
                }

                Log::warning('payment.gateway.status_ignored', array_merge([
                    'payment_id' => $lockedPayment->id,
                    'gateway_status' => $gatewayStatus->value,
                    'reason' => 'paid_final_state',
                ], $safeContext));

                return $lockedPayment->fresh();
            }

            if ($targetPaymentStatus === PaymentStatus::Paid) {
                if ($currentStatus !== PaymentStatus::Pending) {
                    throw ValidationException::withMessages([
                        'payment' => 'Pembayaran tidak berada pada status yang dapat ditandai lunas.',
                    ]);
                }

                if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::AwaitingPayment], true)) {
                    throw ValidationException::withMessages([
                        'payment' => 'Order tidak berada pada status yang menunggu pembayaran.',
                    ]);
                }

                $otherPaidPaymentExists = $order->payments()
                    ->where('status', PaymentStatus::Paid->value)
                    ->whereKeyNot($lockedPayment->id)
                    ->exists();

                if ($otherPaidPaymentExists) {
                    throw ValidationException::withMessages([
                        'payment' => 'Order ini sudah memiliki pembayaran lain yang terverifikasi.',
                    ]);
                }

                $verifiedAt = now();

                $lockedPayment->update([
                    'status' => PaymentStatus::Paid,
                    'paid_at' => $verifiedAt,
                    'verified_by' => null,
                    'verified_at' => $verifiedAt,
                    'rejection_reason' => null,
                ]);

                $order->update(['status' => OrderStatus::Paid]);

                $subscription = $this->subscriptionService->activateForOrder($order, null, $lockedPayment);

                Log::info('payment.gateway.paid', array_merge([
                    'payment_id' => $lockedPayment->id,
                    'order_id' => $order->id,
                    'subscription_id' => $subscription->id,
                ], $safeContext));

                return $lockedPayment->fresh(['order', 'verifier']);
            }

            if ($currentStatus === PaymentStatus::Pending) {
                if ($targetPaymentStatus === PaymentStatus::Pending) {
                    return $lockedPayment->fresh();
                }

                if (in_array($targetPaymentStatus, [PaymentStatus::Failed, PaymentStatus::Expired], true)) {
                    $lockedPayment->update(['status' => $targetPaymentStatus]);

                    Log::info('payment.gateway.status_updated', array_merge([
                        'payment_id' => $lockedPayment->id,
                        'gateway_status' => $gatewayStatus->value,
                        'payment_status' => $targetPaymentStatus->value,
                    ], $safeContext));

                    return $lockedPayment->fresh();
                }
            }

            Log::info('payment.gateway.status_ignored', array_merge([
                'payment_id' => $lockedPayment->id,
                'gateway_status' => $gatewayStatus->value,
                'reason' => 'current_status_'.$currentStatus->value,
            ], $safeContext));

            return $lockedPayment->fresh();
        });
    }

    public function proofDownload(Payment $payment): StreamedResponse
    {
        $payment->loadMissing('order:id,order_number');

        $path = $payment->proof_path;

        if (! is_string($path) || $path === '' || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $identifier = $payment->order?->order_number ?? ('payment-'.$payment->id);
        $filename = 'bukti-pembayaran-'.$identifier.($extension !== '' ? '.'.$extension : '');

        return Storage::disk('local')->download($path, $filename);
    }
}

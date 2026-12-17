<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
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
        private readonly SubscriptionService $subscriptionService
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

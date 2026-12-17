<?php

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionLog;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    /**
     * Tandai seluruh subscription aktif yang sudah melewati end_at sebagai expired.
     * Proses per baris menggunakan transaksi dan lock agar log tidak duplikat.
     */
    public function expireOverdue(?int $invitationId = null): int
    {
        $query = Subscription::query()
            ->where('status', SubscriptionStatus::Active->value)
            ->whereNotNull('end_at')
            ->where('end_at', '<=', now());

        if ($invitationId !== null) {
            $query->where('invitation_id', $invitationId);
        }

        $subscriptionIds = $query->pluck('id');
        $expiredCount = 0;

        foreach ($subscriptionIds as $subscriptionId) {
            $expired = DB::transaction(function () use ($subscriptionId): bool {
                $subscription = Subscription::query()
                    ->whereKey($subscriptionId)
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $subscription instanceof Subscription
                    || $subscription->status !== SubscriptionStatus::Active
                    || $subscription->end_at === null
                    || $subscription->end_at->isFuture()
                ) {
                    return false;
                }

                $oldStatus = $subscription->status;

                $subscription->update([
                    'status' => SubscriptionStatus::Expired,
                ]);

                $this->recordLog(
                    $subscription,
                    null,
                    'expired',
                    $oldStatus,
                    SubscriptionStatus::Expired,
                    'Masa aktif subscription telah berakhir.'
                );

                return true;
            });

            if ($expired) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    public function expireOverdueForInvitation(Invitation $invitation): int
    {
        return $this->expireOverdue($invitation->id);
    }

    /**
     * Aktivasi subscription baru dari order yang sudah dibayar. Jika undangan
     * masih memiliki subscription aktif, order ini otomatis menjadi perpanjangan
     * (extend end_at) sehingga tetap hanya ada satu subscription aktif.
     */
    public function activateForOrder(Order $order, ?User $actor = null, ?Payment $payment = null): Subscription
    {
        return DB::transaction(function () use ($order, $actor, $payment) {
            $invitation = Invitation::query()
                ->whereKey($order->invitation_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->expireOverdueForInvitation($invitation);

            $activeSubscription = Subscription::query()
                ->where('invitation_id', $invitation->id)
                ->where('status', SubscriptionStatus::Active->value)
                ->lockForUpdate()
                ->first();

            $snapshot = is_array($order->package_snapshot) ? $order->package_snapshot : [];
            $durationDays = max(0, (int) ($snapshot['duration_days'] ?? 0));
            $priceSnapshot = (float) ($snapshot['price'] ?? $order->subtotal);
            $featuresSnapshot = is_array($snapshot['features'] ?? null) ? $snapshot['features'] : [];
            $packageNameSnapshot = trim((string) ($snapshot['name'] ?? ''));

            if ($packageNameSnapshot === '') {
                $packageNameSnapshot = (string) ($order->package?->name ?? 'Paket #'.$order->package_id);
            }

            if ($activeSubscription instanceof Subscription) {
                return $this->renewActiveSubscription(
                    $activeSubscription,
                    $invitation,
                    $order,
                    $actor,
                    $payment,
                    $packageNameSnapshot,
                    $priceSnapshot,
                    $featuresSnapshot,
                    $durationDays
                );
            }

            $startAt = $this->resolveStartAt($invitation);
            $endAt = $durationDays > 0 ? $startAt->copy()->addDays($durationDays) : null;

            $subscription = Subscription::create([
                'user_id' => $order->user_id,
                'invitation_id' => $order->invitation_id,
                'package_id' => $order->package_id,
                'package_name_snapshot' => $packageNameSnapshot,
                'start_at' => $startAt,
                'end_at' => $endAt,
                'status' => SubscriptionStatus::Active,
                'price_snapshot' => $priceSnapshot,
                'features_snapshot' => $featuresSnapshot,
                'auto_renew' => false,
            ]);

            $this->recordLog(
                $subscription,
                $actor?->id ?? $order->user_id,
                'activated',
                null,
                SubscriptionStatus::Active,
                'Order '.$order->order_number
                    .($payment ? ' / Payment #'.$payment->id : '')
                    .' Paket '.$packageNameSnapshot.'.'
            );

            $this->syncPublishedInvitationExpiry($invitation, $endAt);

            return $subscription;
        });
    }

    /**
     * Batalkan subscription aktif. Alasan wajib dan seluruh perubahan dicatat.
     */
    public function cancel(Subscription $subscription, User $actor, string $reason): Subscription
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pembatalan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($subscription, $actor, $reason) {
            $invitation = Invitation::query()
                ->whereKey($subscription->invitation_id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked = Subscription::query()
                ->whereKey($subscription->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [SubscriptionStatus::Active, SubscriptionStatus::Pending], true)) {
                throw ValidationException::withMessages([
                    'subscription' => 'Subscription dengan status ini tidak dapat dibatalkan.',
                ]);
            }

            $oldStatus = $locked->status;

            $locked->update([
                'status' => SubscriptionStatus::Cancelled,
            ]);

            $this->recordLog(
                $locked,
                $actor->id,
                'cancelled',
                $oldStatus,
                SubscriptionStatus::Cancelled,
                $reason
            );

            if ($invitation->status === InvitationStatus::Published) {
                $invitation->update(['expired_at' => now()]);
            }

            return $locked->fresh();
        });
    }

    private function renewActiveSubscription(
        Subscription $activeSubscription,
        Invitation $invitation,
        Order $order,
        ?User $actor,
        ?Payment $payment,
        string $packageNameSnapshot,
        float $priceSnapshot,
        array $featuresSnapshot,
        int $durationDays
    ): Subscription {
        if ($activeSubscription->end_at === null) {
            throw ValidationException::withMessages([
                'subscription' => 'Undangan ini sudah memiliki subscription aktif tanpa batas waktu.',
            ]);
        }

        $oldEndAt = $activeSubscription->end_at->copy();
        $oldPackageName = $activeSubscription->displayPackageName();
        $newEndAt = $durationDays > 0 ? $oldEndAt->copy()->addDays($durationDays) : null;

        $activeSubscription->update([
            'package_id' => $order->package_id,
            'package_name_snapshot' => $packageNameSnapshot,
            'end_at' => $newEndAt,
            'price_snapshot' => $priceSnapshot,
            'features_snapshot' => $featuresSnapshot,
        ]);

        $notes = sprintf(
            'Perpanjangan order %s%s dari paket %s ke %s. Masa aktif %s s.d. %s.',
            $order->order_number,
            $payment ? ' / Payment #'.$payment->id : '',
            $oldPackageName,
            $packageNameSnapshot,
            $oldEndAt->format('d M Y H:i'),
            $newEndAt ? $newEndAt->format('d M Y H:i') : 'tanpa batas'
        );

        $this->recordLog(
            $activeSubscription,
            $actor?->id ?? $order->user_id,
            'renewed',
            SubscriptionStatus::Active,
            SubscriptionStatus::Active,
            $notes
        );

        $this->syncPublishedInvitationExpiry($invitation, $newEndAt);

        return $activeSubscription->fresh();
    }

    private function recordLog(
        Subscription $subscription,
        ?int $userId,
        string $action,
        ?SubscriptionStatus $oldStatus,
        ?SubscriptionStatus $newStatus,
        ?string $notes
    ): void {
        SubscriptionLog::create([
            'subscription_id' => $subscription->id,
            'user_id' => $userId,
            'action' => $action,
            'old_status' => $oldStatus?->value,
            'new_status' => $newStatus?->value,
            'notes' => $notes,
        ]);
    }

    private function syncPublishedInvitationExpiry(Invitation $invitation, ?CarbonInterface $expiresAt): void
    {
        if ($invitation->status !== InvitationStatus::Published) {
            return;
        }

        $invitation->update([
            'expired_at' => $expiresAt,
        ]);
    }

    private function resolveStartAt(Invitation $invitation): CarbonInterface
    {
        $basis = strtolower(trim((string) config('payment.subscription_start_basis', 'payment')));

        if ($basis === 'publish') {
            return $invitation->published_at
                ? $invitation->published_at->copy()
                : now();
        }

        return now();
    }
}

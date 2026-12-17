<?php

namespace App\Services;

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
    public function expireOverdueForInvitation(Invitation $invitation): int
    {
        $subscriptions = Subscription::query()
            ->where('invitation_id', $invitation->id)
            ->where('status', SubscriptionStatus::Active->value)
            ->whereNotNull('end_at')
            ->where('end_at', '<=', now())
            ->get();

        foreach ($subscriptions as $subscription) {
            $oldStatus = $subscription->status;
            $subscription->update(['status' => SubscriptionStatus::Expired]);

            SubscriptionLog::create([
                'subscription_id' => $subscription->id,
                'user_id' => null,
                'action' => 'expired',
                'old_status' => $oldStatus->value,
                'new_status' => SubscriptionStatus::Expired->value,
                'notes' => 'Masa aktif subscription telah berakhir.',
            ]);
        }

        return $subscriptions->count();
    }

    public function activateForOrder(Order $order, ?User $actor = null, ?Payment $payment = null): Subscription
    {
        return DB::transaction(function () use ($order, $actor, $payment) {
            $invitation = Invitation::query()
                ->whereKey($order->invitation_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->expireOverdueForInvitation($invitation);

            $hasActiveSubscription = Subscription::query()
                ->where('invitation_id', $invitation->id)
                ->where('status', SubscriptionStatus::Active->value)
                ->exists();

            if ($hasActiveSubscription) {
                throw ValidationException::withMessages([
                    'subscription' => 'Undangan ini sudah memiliki subscription aktif. Pembayaran tidak dapat mengaktifkan subscription ganda.',
                ]);
            }

            $snapshot = is_array($order->package_snapshot) ? $order->package_snapshot : [];
            $durationDays = (int) ($snapshot['duration_days'] ?? 0);
            $priceSnapshot = (float) ($snapshot['price'] ?? $order->subtotal);
            $featuresSnapshot = is_array($snapshot['features'] ?? null) ? $snapshot['features'] : [];

            $startAt = $this->resolveStartAt($invitation);
            $endAt = $durationDays > 0 ? $startAt->copy()->addDays($durationDays) : null;

            $subscription = Subscription::create([
                'user_id' => $order->user_id,
                'invitation_id' => $order->invitation_id,
                'package_id' => $order->package_id,
                'start_at' => $startAt,
                'end_at' => $endAt,
                'status' => SubscriptionStatus::Active,
                'price_snapshot' => $priceSnapshot,
                'features_snapshot' => $featuresSnapshot,
                'auto_renew' => false,
            ]);

            SubscriptionLog::create([
                'subscription_id' => $subscription->id,
                'user_id' => $actor?->id ?? $order->user_id,
                'action' => 'activated',
                'old_status' => null,
                'new_status' => SubscriptionStatus::Active->value,
                'notes' => 'Order '.$order->order_number.($payment ? ' / Payment #'.$payment->id : ''),
            ]);

            return $subscription;
        });
    }

    private function resolveStartAt(Invitation $invitation): CarbonInterface
    {
        $basis = (string) config('payment.subscription_start_basis', 'payment');

        if ($basis === 'publish') {
            return $invitation->published_at
                ? $invitation->published_at->copy()
                : now();
        }

        return now();
    }
}

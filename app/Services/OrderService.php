<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly PackageFeatureService $packageFeatureService,
        private readonly SubscriptionService $subscriptionService
    ) {}

    public function createOrder(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            $invitation = Invitation::query()
                ->where('user_id', $user->id)
                ->whereKey($data['invitation_id'])
                ->lockForUpdate()
                ->first();

            if (! $invitation) {
                throw ValidationException::withMessages([
                    'invitation_id' => 'Undangan tidak ditemukan atau bukan milik Anda.',
                ]);
            }

            $package = Package::query()
                ->with('features')
                ->whereKey($data['package_id'])
                ->where('status', 'active')
                ->first();

            if (! $package) {
                throw ValidationException::withMessages([
                    'package_id' => 'Paket tidak ditemukan atau tidak aktif.',
                ]);
            }

            if ((float) $package->price <= 0) {
                throw ValidationException::withMessages([
                    'package_id' => 'Paket gratis tidak memerlukan pembayaran.',
                ]);
            }

            $this->expireOverdueOrders($user->id);
            $this->subscriptionService->expireOverdueForInvitation($invitation);

            $activeSubscription = $invitation->subscriptions()
                ->where('status', SubscriptionStatus::Active->value)
                ->where(function ($query) {
                    $query->whereNull('end_at')->orWhere('end_at', '>', now());
                })
                ->lockForUpdate()
                ->first();

            // Subscription aktif berbatas waktu boleh diperpanjang lewat order baru.
            // Subscription tanpa batas waktu tidak memerlukan perpanjangan.
            if ($activeSubscription && $activeSubscription->end_at === null) {
                throw ValidationException::withMessages([
                    'invitation_id' => 'Undangan ini sudah memiliki paket aktif tanpa batas waktu.',
                ]);
            }

            $hasOpenOrder = Order::query()
                ->where('invitation_id', $invitation->id)
                ->whereIn('status', [OrderStatus::Pending->value, OrderStatus::AwaitingPayment->value])
                ->exists();

            if ($hasOpenOrder) {
                throw ValidationException::withMessages([
                    'invitation_id' => 'Masih ada order yang belum selesai untuk undangan ini. Selesaikan atau batalkan order tersebut terlebih dahulu.',
                ]);
            }

            $packageSnapshot = $this->packageFeatureService->buildOrderPackageSnapshot($package);
            $subtotal = (float) $package->price;
            $discount = 0.0;
            $total = max(0, $subtotal - $discount);
            $expiryHours = max(1, (int) config('payment.order_expiry_hours', 24));

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'invitation_id' => $invitation->id,
                'package_id' => $package->id,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'package_snapshot' => $packageSnapshot,
                'status' => OrderStatus::Pending,
                'expires_at' => now()->addHours($expiryHours),
            ]);

            Log::info('order.created', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'user_id' => $user->id,
                'invitation_id' => $invitation->id,
                'package_id' => $package->id,
                'total_amount' => $order->total_amount,
            ]);

            return $order;
        });
    }

    public function expireOverdueOrders(?int $userId = null): int
    {
        $query = Order::query()
            ->whereIn('status', [OrderStatus::Pending->value, OrderStatus::AwaitingPayment->value])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->whereDoesntHave('payments', function ($paymentQuery) {
                $paymentQuery->where('status', PaymentStatus::Submitted->value);
            });

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        $orders = $query->get();
        $expiredCount = 0;

        foreach ($orders as $order) {
            $order->update(['status' => OrderStatus::Expired]);
            $expiredCount++;

            Log::info('order.expired', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
            ]);
        }

        return $expiredCount;
    }

    public function expireIfOverdue(Order $order): Order
    {
        if (
            in_array($order->status, [OrderStatus::Pending, OrderStatus::AwaitingPayment], true)
            && $order->expires_at !== null
            && $order->expires_at->isPast()
            && ! $order->payments()->where('status', PaymentStatus::Submitted->value)->exists()
        ) {
            $order->update(['status' => OrderStatus::Expired]);

            Log::info('order.expired', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
            ]);

            $order->refresh();
        }

        return $order;
    }

    public function cancelOrder(Order $order, User $actor): Order
    {
        return DB::transaction(function () use ($order, $actor) {
            $locked = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->user_id !== $actor->id) {
                throw new AuthorizationException('Anda tidak berwenang membatalkan order ini.');
            }

            if (! in_array($locked->status, [OrderStatus::Pending, OrderStatus::AwaitingPayment], true)) {
                throw ValidationException::withMessages([
                    'order' => 'Order dengan status ini tidak dapat dibatalkan.',
                ]);
            }

            $hasActivePayment = $locked->payments()
                ->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::Submitted->value])
                ->exists();

            if ($hasActivePayment) {
                throw ValidationException::withMessages([
                    'order' => 'Order tidak dapat dibatalkan karena masih ada pembayaran yang menunggu verifikasi.',
                ]);
            }

            $locked->update(['status' => OrderStatus::Cancelled]);

            Log::info('order.cancelled', [
                'order_id' => $locked->id,
                'order_number' => $locked->order_number,
                'user_id' => $actor->id,
            ]);

            return $locked->fresh();
        });
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}

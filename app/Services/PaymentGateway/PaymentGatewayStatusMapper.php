<?php

namespace App\Services\PaymentGateway;

use App\Enums\GatewayTransactionStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;

class PaymentGatewayStatusMapper
{
    /**
     * Petakan status mentah dari provider ke status transaksi yang dinormalisasi.
     *
     * @param  array<string, string|GatewayTransactionStatus>  $map
     */
    public function mapRawStatus(string $rawStatus, array $map = []): GatewayTransactionStatus
    {
        $normalized = strtolower(trim($rawStatus));

        if ($normalized === '') {
            return GatewayTransactionStatus::Unknown;
        }

        foreach ($map as $raw => $mapped) {
            if (strtolower(trim((string) $raw)) !== $normalized) {
                continue;
            }

            if ($mapped instanceof GatewayTransactionStatus) {
                return $mapped;
            }

            return GatewayTransactionStatus::tryFrom(strtolower(trim((string) $mapped)))
                ?? GatewayTransactionStatus::Unknown;
        }

        return GatewayTransactionStatus::tryFrom($normalized)
            ?? GatewayTransactionStatus::Unknown;
    }

    /**
     * Petakan status gateway ke status internal Payment.
     * Mengembalikan null untuk status Unknown agar tidak ada perubahan state.
     */
    public function toPaymentStatus(GatewayTransactionStatus $status): ?PaymentStatus
    {
        return match ($status) {
            GatewayTransactionStatus::Pending => PaymentStatus::Pending,
            GatewayTransactionStatus::Paid => PaymentStatus::Paid,
            GatewayTransactionStatus::Failed => PaymentStatus::Failed,
            GatewayTransactionStatus::Expired => PaymentStatus::Expired,
            GatewayTransactionStatus::Cancelled => PaymentStatus::Failed,
            GatewayTransactionStatus::Refunded => PaymentStatus::Refunded,
            GatewayTransactionStatus::Unknown => null,
        };
    }

    public function toOrderStatus(PaymentStatus $status): ?OrderStatus
    {
        return match ($status) {
            PaymentStatus::Paid => OrderStatus::Paid,
            PaymentStatus::Refunded => OrderStatus::Refunded,
            default => null,
        };
    }
}

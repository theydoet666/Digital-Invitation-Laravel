<?php

namespace App\Services\PaymentGateway;

use App\Enums\GatewayTransactionStatus;

/**
 * Hasil normalisasi pembuatan transaksi dari payment gateway.
 */
final class PaymentGatewayTransaction
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $providerReference,
        public readonly ?string $paymentUrl,
        public readonly GatewayTransactionStatus $status = GatewayTransactionStatus::Pending,
        public readonly array $raw = [],
    ) {}
}

<?php

namespace App\Services\PaymentGateway;

use App\Enums\GatewayTransactionStatus;

/**
 * Payload webhook yang sudah diverifikasi signature-nya dan dinormalisasi.
 */
final class PaymentGatewayWebhook
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly string $eventId,
        public readonly string $providerReference,
        public readonly GatewayTransactionStatus $status,
        public readonly array $payload = [],
        public readonly ?string $rawStatus = null,
    ) {}
}

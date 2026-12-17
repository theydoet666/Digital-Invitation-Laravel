<?php

namespace App\Services\PaymentGateway;

use App\Models\Payment;
use App\Models\PaymentWebhookEvent;

final class PaymentWebhookResult
{
    public const STATUS_PROCESSED = 'processed';

    public const STATUS_DUPLICATE = 'duplicate';

    public const STATUS_IGNORED = 'ignored';

    public const STATUS_FAILED = 'failed';

    public function __construct(
        public readonly string $status,
        public readonly ?Payment $payment = null,
        public readonly ?PaymentWebhookEvent $event = null,
    ) {}

    public function httpStatus(): int
    {
        return $this->status === self::STATUS_FAILED ? 500 : 200;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'event_id' => $this->event?->event_id,
        ];
    }
}

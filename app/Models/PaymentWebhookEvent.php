<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentWebhookEvent extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_IGNORED = 'ignored';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'payment_provider_id',
        'provider',
        'event_id',
        'payload',
        'processing_status',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function providerModel(): BelongsTo
    {
        return $this->belongsTo(PaymentProvider::class, 'payment_provider_id');
    }

    public function markProcessed(): self
    {
        $this->update([
            'processing_status' => self::STATUS_PROCESSED,
            'processed_at' => now(),
        ]);

        return $this;
    }

    public function markIgnored(): self
    {
        $this->update([
            'processing_status' => self::STATUS_IGNORED,
            'processed_at' => now(),
        ]);

        return $this;
    }

    public function markFailed(): self
    {
        $this->update([
            'processing_status' => self::STATUS_FAILED,
            'processed_at' => null,
        ]);

        return $this;
    }
}

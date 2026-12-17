<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'invitation_id',
        'package_id',
        'package_name_snapshot',
        'start_at',
        'end_at',
        'status',
        'price_snapshot',
        'features_snapshot',
        'auto_renew',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'status' => SubscriptionStatus::class,
            'price_snapshot' => 'decimal:2',
            'features_snapshot' => 'array',
            'auto_renew' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(SubscriptionLog::class);
    }

    public function latestLog(): HasOne
    {
        return $this->hasOne(SubscriptionLog::class)->latestOfMany();
    }

    public function isActiveNow(): bool
    {
        return $this->status === SubscriptionStatus::Active
            && ($this->start_at === null || $this->start_at->lte(now()))
            && ($this->end_at === null || $this->end_at->isFuture());
    }

    public function displayPackageName(): string
    {
        return (string) ($this->package_name_snapshot
            ?? $this->package?->name
            ?? ('Paket #'.$this->package_id));
    }
}

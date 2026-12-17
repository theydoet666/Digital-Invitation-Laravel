<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentProvider extends Model
{
    protected $fillable = [
        'name',
        'code',
        'credentials',
        'is_sandbox',
        'is_active',
    ];

    protected $hidden = [
        'credentials',
    ];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'is_sandbox' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function webhookEvents(): HasMany
    {
        return $this->hasMany(PaymentWebhookEvent::class);
    }

    /**
     * Ambil satu nilai credential tanpa pernah mengekspos seluruh isinya ke luar.
     */
    public function credential(string $key, mixed $default = null): mixed
    {
        $credentials = $this->credentials;

        return is_array($credentials) ? ($credentials[$key] ?? $default) : $default;
    }
}

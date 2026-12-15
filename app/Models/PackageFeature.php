<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageFeature extends Model
{
    protected $fillable = [
        'package_id',
        'feature_key',
        'feature_value',
        'value_type',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}

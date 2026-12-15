<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvitationVisitor extends Model
{
    protected $fillable = [
        'invitation_id',
        'visitor_token',
        'first_seen_at',
        'last_seen_at',
        'visit_count',
    ];

    protected function casts(): array
    {
        return [
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'visit_count' => 'integer',
        ];
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(InvitationView::class, 'visitor_id');
    }
}

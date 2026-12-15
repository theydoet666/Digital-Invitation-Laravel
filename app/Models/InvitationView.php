<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvitationView extends Model
{
    protected $fillable = [
        'invitation_id',
        'visitor_id',
        'viewed_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'viewed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(InvitationVisitor::class, 'visitor_id');
    }
}

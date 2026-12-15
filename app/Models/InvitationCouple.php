<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvitationCouple extends Model
{
    protected $fillable = [
        'invitation_id',
        'groom_name',
        'groom_nickname',
        'groom_father',
        'groom_mother',
        'groom_child_order',
        'groom_photo',
        'groom_instagram',
        'bride_name',
        'bride_nickname',
        'bride_father',
        'bride_mother',
        'bride_child_order',
        'bride_photo',
        'bride_instagram',
    ];

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }
}

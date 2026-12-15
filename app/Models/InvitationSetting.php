<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvitationSetting extends Model
{
    protected $fillable = [
        'invitation_id',
        'show_countdown',
        'show_story',
        'show_gallery',
        'show_rsvp',
        'show_comments',
        'show_gift',
        'show_guest_name',
        'opening_text',
        'closing_text',
        'extra_settings',
    ];

    protected function casts(): array
    {
        return [
            'show_countdown' => 'boolean',
            'show_story' => 'boolean',
            'show_gallery' => 'boolean',
            'show_rsvp' => 'boolean',
            'show_comments' => 'boolean',
            'show_gift' => 'boolean',
            'show_guest_name' => 'boolean',
            'extra_settings' => 'array',
        ];
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }
}

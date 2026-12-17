<?php

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invitation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'template_id',
        'title',
        'slug',
        'invitation_type',
        'status',
        'published_at',
        'expired_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvitationStatus::class,
            'published_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    public function couple(): HasOne
    {
        return $this->hasOne(InvitationCouple::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(InvitationEvent::class)->orderBy('sort_order');
    }

    public function stories(): HasMany
    {
        return $this->hasMany(InvitationStory::class)->orderBy('sort_order');
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(InvitationGallery::class)->orderBy('sort_order');
    }

    public function settings(): HasOne
    {
        return $this->hasOne(InvitationSetting::class);
    }

    public function music(): HasMany
    {
        return $this->hasMany(InvitationMusic::class);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(InvitationAccount::class)->orderBy('sort_order');
    }

    public function guests(): HasMany
    {
        return $this->hasMany(InvitationGuest::class);
    }

    public function rsvps(): HasMany
    {
        return $this->hasMany(InvitationRsvp::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(InvitationComment::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->where('status', SubscriptionStatus::Active->value)
            ->where(function ($query) {
                $query->whereNull('end_at')->orWhere('end_at', '>', now());
            })
            ->latestOfMany();
    }

    public function visitors(): HasMany
    {
        return $this->hasMany(InvitationVisitor::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(InvitationView::class);
    }
}

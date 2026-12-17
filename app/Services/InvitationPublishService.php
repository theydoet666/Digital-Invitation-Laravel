<?php

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserStatus;
use App\Models\Invitation;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class InvitationPublishService
{
    public function __construct(
        private readonly TemplateResolver $templateResolver,
        private readonly PackageFeatureService $packageFeatureService
    ) {}

    /**
     * Daftar syarat yang belum terpenuhi untuk mempublikasikan undangan.
     *
     * @return list<string>
     */
    public function missingRequirements(Invitation $invitation): array
    {
        $invitation->load([
            'template.minimumPackage',
            'couple',
            'events',
            'user',
            'subscriptions.package',
        ]);

        $errors = [];

        if (trim((string) $invitation->title) === '') {
            $errors[] = 'Judul undangan wajib diisi.';
        }

        $slug = (string) $invitation->slug;
        if (
            strlen($slug) < 3
            || strlen($slug) > 100
            || ! InvitationService::isValidSlugFormat($slug)
        ) {
            $errors[] = 'Slug undangan tidak valid. Gunakan huruf kecil, angka, dan tanda hubung (-), minimal 3 karakter.';
        } elseif (InvitationService::isReservedSlugValue($slug)) {
            $errors[] = 'Slug undangan menggunakan alamat sistem yang tidak diperbolehkan.';
        } elseif (
            Invitation::withTrashed()
                ->where('slug', $slug)
                ->whereKeyNot($invitation->getKey())
                ->exists()
        ) {
            $errors[] = 'Slug undangan sudah digunakan oleh undangan lain.';
        }

        $owner = $invitation->user;
        if (! $owner || $owner->status !== UserStatus::Active) {
            $errors[] = 'Status akun pemilik undangan harus aktif untuk mempublikasikan undangan.';
        }

        $template = $invitation->template;
        if (! $template) {
            $errors[] = 'Template undangan tidak ditemukan.';
        } else {
            if ($template->status !== 'active') {
                $errors[] = 'Template undangan tidak aktif. Pilih template lain yang tersedia.';
            }

            try {
                $this->templateResolver->resolve($template);
            } catch (InvalidArgumentException) {
                $errors[] = 'Template undangan tidak tersedia atau tidak terdaftar dalam whitelist.';
            }

            if (! $this->packageFeatureService->canUseTemplateForInvitation($invitation, $template)) {
                $errors[] = 'Paket undangan saat ini tidak mendukung template yang dipilih.';
            }
        }

        $couple = $invitation->couple;
        if (
            ! $couple
            || trim((string) $couple->groom_name) === ''
            || trim((string) $couple->bride_name) === ''
        ) {
            $errors[] = 'Data mempelai pria dan wanita wajib dilengkapi.';
        }

        if ($invitation->events->isEmpty()) {
            $errors[] = 'Minimal satu acara wajib ditambahkan sebelum undangan dipublikasikan.';
        } else {
            foreach ($invitation->events as $event) {
                if (
                    trim((string) $event->event_name) === ''
                    || ! $event->event_date
                    || trim((string) $event->start_time) === ''
                    || trim((string) $event->venue_name) === ''
                    || trim((string) $event->address) === ''
                ) {
                    $errors[] = 'Data acara belum lengkap. Lengkapi nama acara, tanggal, waktu, venue, dan alamat.';
                    break;
                }
            }
        }

        if (
            $this->requiresActiveSubscription($invitation)
            && ! $this->findActiveSubscription($invitation)
        ) {
            $errors[] = 'Paket undangan ini memerlukan subscription aktif sebelum dipublikasikan.';
        }

        return $errors;
    }

    /**
     * @throws ValidationException
     */
    public function assertPublishable(Invitation $invitation): void
    {
        if ($invitation->status !== InvitationStatus::Draft) {
            throw ValidationException::withMessages([
                'publish' => 'Hanya undangan berstatus draft yang dapat dipublikasikan.',
            ]);
        }

        $errors = $this->missingRequirements($invitation);

        if ($errors !== []) {
            throw ValidationException::withMessages(['publish' => $errors]);
        }
    }

    /**
     * @throws ValidationException
     */
    public function publish(Invitation $invitation): Invitation
    {
        return DB::transaction(function () use ($invitation) {
            $locked = $this->lockInvitation($invitation);

            $this->assertPublishable($locked);

            $activeSubscription = $this->findActiveSubscription($locked);

            $locked->update([
                'status' => InvitationStatus::Published,
                'published_at' => now(),
                'expired_at' => $activeSubscription?->end_at,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * @throws ValidationException
     */
    public function unpublish(Invitation $invitation): Invitation
    {
        return DB::transaction(function () use ($invitation) {
            $locked = $this->lockInvitation($invitation);

            if ($locked->status !== InvitationStatus::Published) {
                throw ValidationException::withMessages([
                    'unpublish' => 'Hanya undangan yang sudah dipublikasikan yang dapat dibatalkan publikasinya.',
                ]);
            }

            $locked->update([
                'status' => InvitationStatus::Draft,
                'published_at' => null,
                'expired_at' => null,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * @throws ValidationException
     */
    public function suspend(Invitation $invitation): Invitation
    {
        return DB::transaction(function () use ($invitation) {
            $locked = $this->lockInvitation($invitation);

            if ($locked->status !== InvitationStatus::Published) {
                throw ValidationException::withMessages([
                    'suspend' => 'Hanya undangan berstatus published yang dapat ditangguhkan.',
                ]);
            }

            $locked->update([
                'status' => InvitationStatus::Suspended,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * @throws ValidationException
     */
    public function expire(Invitation $invitation, ?\Carbon\CarbonInterface $expiredAt = null): Invitation
    {
        return DB::transaction(function () use ($invitation, $expiredAt) {
            $locked = $this->lockInvitation($invitation);

            if ($locked->status === InvitationStatus::Expired) {
                return $locked;
            }

            if ($locked->status !== InvitationStatus::Published) {
                throw ValidationException::withMessages([
                    'expire' => 'Hanya undangan berstatus published yang dapat diubah menjadi expired.',
                ]);
            }

            $locked->update([
                'status' => InvitationStatus::Expired,
                'expired_at' => $expiredAt ?? now(),
            ]);

            return $locked->fresh();
        });
    }

    public function hasActiveSubscription(Invitation $invitation): bool
    {
        $invitation->loadMissing('subscriptions');

        return $this->findActiveSubscription($invitation) !== null;
    }

    public function requiresActiveSubscription(Invitation $invitation): bool
    {
        $invitation->loadMissing(['template.minimumPackage', 'subscriptions.package']);

        $minimumPackage = $invitation->template?->minimumPackage;
        if ($minimumPackage && (float) $minimumPackage->price > 0) {
            return true;
        }

        return $invitation->subscriptions->contains(function (Subscription $subscription): bool {
            return (float) $subscription->price_snapshot > 0
                || (float) ($subscription->package?->price ?? 0) > 0;
        });
    }

    private function findActiveSubscription(Invitation $invitation): ?Subscription
    {
        return $invitation->subscriptions->first(function (Subscription $subscription) use ($invitation): bool {
            return $subscription->user_id === $invitation->user_id
                && $subscription->status === SubscriptionStatus::Active
                && ($subscription->start_at === null || $subscription->start_at->lte(now()))
                && ($subscription->end_at === null || $subscription->end_at->isFuture());
        });
    }

    private function lockInvitation(Invitation $invitation): Invitation
    {
        return Invitation::query()
            ->whereKey($invitation->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }
}

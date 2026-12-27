<?php

namespace App\Services;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\InvitationAccount;
use App\Models\InvitationCouple;
use App\Models\InvitationEvent;
use App\Models\InvitationGallery;
use App\Models\InvitationMusic;
use App\Models\InvitationSetting;
use App\Models\InvitationStory;
use App\Models\Template;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class InvitationService
{
    /**
     * Daftar slug yang dipakai oleh route sistem dan tidak boleh menjadi slug undangan publik.
     *
     * @var list<string>
     */
    public const RESERVED_SLUGS = [
        'admin',
        'login',
        'register',
        'logout',
        'forgot-password',
        'reset-password',
        'profile',
        'dashboard',
        'api',
        'storage',
        'up',
        'build',
        'assets',
        'css',
        'js',
        'images',
        'webhook',
        'webhooks',
        'payment',
        'payments',
        'robots',
        'sitemap',
    ];

    public function __construct(
        private readonly PackageFeatureService $packageFeatureService
    ) {}

    /**
     * @return list<string>
     */
    public function reservedSlugs(): array
    {
        return self::RESERVED_SLUGS;
    }

    /**
     * Pola regex constraint untuk route catch-all /{slug}.
     * Menolak reserved slug dan hanya menerima format slug undangan yang valid.
     */
    public static function publicSlugRoutePattern(): string
    {
        $reserved = implode('|', array_map(
            static fn (string $slug): string => preg_quote($slug, '/'),
            self::RESERVED_SLUGS
        ));

        return '(?!(?:'.$reserved.')$)[a-z0-9]+(?:-[a-z0-9]+)*';
    }

    public static function isValidSlugFormat(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug);
    }

    public static function isReservedSlugValue(string $slug): bool
    {
        return in_array(strtolower($slug), self::RESERVED_SLUGS, true);
    }

    public function isReservedSlug(string $slug): bool
    {
        return self::isReservedSlugValue($slug);
    }

    public function createInvitation(User $user, array $data): Invitation
    {
        $maxInvitations = $this->packageFeatureService->getUserMaxInvitations($user);
        $currentCount = $user->invitations()->count();

        if ($currentCount >= $maxInvitations) {
            throw ValidationException::withMessages([
                'title' => "Batas maksimal undangan ({$maxInvitations}) untuk paket Anda telah tercapai.",
            ]);
        }

        $template = Template::query()
            ->where('id', $data['template_id'])
            ->where('status', 'active')
            ->first();

        if (! $template) {
            throw ValidationException::withMessages([
                'template_id' => 'Template yang dipilih tidak aktif atau tidak ditemukan.',
            ]);
        }

        if (! $this->packageFeatureService->canUseTemplateForInvitation(null, $template)) {
            throw ValidationException::withMessages([
                'template_id' => 'Template ini memerlukan paket berlangganan yang lebih tinggi.',
            ]);
        }

        return DB::transaction(function () use ($user, $template, $data) {
            $invitation = Invitation::create([
                'user_id' => $user->id,
                'template_id' => $template->id,
                'title' => trim($data['title']),
                'slug' => strtolower(trim($data['slug'])),
                'invitation_type' => 'wedding',
                'status' => InvitationStatus::Draft,
            ]);

            InvitationSetting::create([
                'invitation_id' => $invitation->id,
            ]);

            return $invitation;
        });
    }

    public function updateBasicInfo(Invitation $invitation, array $data): Invitation
    {
        $template = Template::query()
            ->where('id', $data['template_id'])
            ->where('status', 'active')
            ->first();

        if (! $template) {
            throw ValidationException::withMessages([
                'template_id' => 'Template yang dipilih tidak aktif atau tidak ditemukan.',
            ]);
        }

        if (! $this->packageFeatureService->canUseTemplateForInvitation($invitation, $template)) {
            throw ValidationException::withMessages([
                'template_id' => 'Template ini memerlukan paket berlangganan yang sesuai.',
            ]);
        }

        $invitation->update([
            'template_id' => $template->id,
            'title' => trim($data['title']),
            'slug' => strtolower(trim($data['slug'])),
        ]);

        return $invitation->fresh();
    }

    public function saveCouple(
        Invitation $invitation,
        array $data,
        ?UploadedFile $groomPhoto = null,
        ?UploadedFile $bridePhoto = null
    ): InvitationCouple {
        return DB::transaction(function () use ($invitation, $data, $groomPhoto, $bridePhoto) {
            $existing = $invitation->couple;

            $groomPhotoPath = $existing?->groom_photo;
            if ($groomPhoto) {
                if ($groomPhotoPath) {
                    Storage::disk('public')->delete($groomPhotoPath);
                }
                $groomPhotoPath = $groomPhoto->store("invitations/{$invitation->id}/couple", 'public');
            }

            $bridePhotoPath = $existing?->bride_photo;
            if ($bridePhoto) {
                if ($bridePhotoPath) {
                    Storage::disk('public')->delete($bridePhotoPath);
                }
                $bridePhotoPath = $bridePhoto->store("invitations/{$invitation->id}/couple", 'public');
            }

            return InvitationCouple::updateOrCreate(
                ['invitation_id' => $invitation->id],
                [
                    'groom_name' => trim($data['groom_name']),
                    'groom_nickname' => $data['groom_nickname'] ?? null,
                    'groom_father' => $data['groom_father'] ?? null,
                    'groom_mother' => $data['groom_mother'] ?? null,
                    'groom_child_order' => $data['groom_child_order'] ?? null,
                    'groom_photo' => $groomPhotoPath,
                    'groom_instagram' => $data['groom_instagram'] ?? null,
                    'bride_name' => trim($data['bride_name']),
                    'bride_nickname' => $data['bride_nickname'] ?? null,
                    'bride_father' => $data['bride_father'] ?? null,
                    'bride_mother' => $data['bride_mother'] ?? null,
                    'bride_child_order' => $data['bride_child_order'] ?? null,
                    'bride_photo' => $bridePhotoPath,
                    'bride_instagram' => $data['bride_instagram'] ?? null,
                ]
            );
        });
    }

    public function addEvent(Invitation $invitation, array $data): InvitationEvent
    {
        return $invitation->events()->create([
            'event_name' => trim($data['event_name']),
            'event_date' => $data['event_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'] ?? null,
            'timezone' => $data['timezone'] ?? 'Asia/Jakarta',
            'venue_name' => trim($data['venue_name']),
            'address' => trim($data['address']),
            'maps_url' => $data['maps_url'] ?? null,
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    public function addStory(Invitation $invitation, array $data): InvitationStory
    {
        return $invitation->stories()->create([
            'title' => trim($data['title']),
            'story_date' => $data['story_date'] ?? null,
            'description' => trim($data['description']),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    public function addGallery(Invitation $invitation, UploadedFile $image, ?string $caption = null, int $sortOrder = 0): InvitationGallery
    {
        $maxGallery = $this->packageFeatureService->getLimit($invitation, 'max_gallery', 3);

        if ($invitation->galleries()->count() >= $maxGallery) {
            throw ValidationException::withMessages([
                'image' => "Batas maksimal galeri ({$maxGallery} foto) untuk paket Anda telah tercapai.",
            ]);
        }

        $path = $image->store("invitations/{$invitation->id}/gallery", 'public');

        return $invitation->galleries()->create([
            'image_path' => $path,
            'caption' => $caption,
            'sort_order' => $sortOrder,
        ]);
    }

    public function deleteGallery(InvitationGallery $gallery): void
    {
        Storage::disk('public')->delete($gallery->image_path);
        $gallery->delete();
    }

    public function saveMusic(Invitation $invitation, string $title, ?UploadedFile $audioFile, bool $isActive): InvitationMusic
    {
        if (! $this->packageFeatureService->hasFeature($invitation, 'music')) {
            throw ValidationException::withMessages([
                'music' => 'Paket Anda saat ini tidak mendukung fitur musik latar.',
            ]);
        }

        return DB::transaction(function () use ($invitation, $title, $audioFile, $isActive) {
            $existing = $invitation->music()->first();
            $filePath = $existing?->file_path;

            if ($audioFile) {
                if ($filePath) {
                    Storage::disk('public')->delete($filePath);
                }
                $filePath = $audioFile->store("invitations/{$invitation->id}/music", 'public');
            }

            if (! $filePath) {
                throw ValidationException::withMessages([
                    'file' => 'Silakan unggah file audio terlebih dahulu.',
                ]);
            }

            if ($existing) {
                $existing->update([
                    'title' => trim($title),
                    'file_path' => $filePath,
                    'is_active' => $isActive,
                ]);

                return $existing->fresh();
            }

            return $invitation->music()->create([
                'title' => trim($title),
                'file_path' => $filePath,
                'is_active' => $isActive,
            ]);
        });
    }

    public function addAccount(Invitation $invitation, array $data): InvitationAccount
    {
        if (! $this->packageFeatureService->hasFeature($invitation, 'digital_gift')) {
            throw ValidationException::withMessages([
                'bank_name' => 'Paket Anda saat ini tidak mendukung fitur Digital Gift.',
            ]);
        }

        return $invitation->accounts()->create([
            'bank_name' => trim($data['bank_name']),
            'account_number' => trim($data['account_number']),
            'account_holder' => trim($data['account_holder']),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    public function saveSectionSettings(
        Invitation $invitation,
        array $data,
        ?UploadedFile $coverPhoto = null
    ): InvitationSetting {
        $canRsvp = $this->packageFeatureService->hasFeature($invitation, 'rsvp');
        $canGuestbook = $this->packageFeatureService->hasFeature($invitation, 'guestbook');
        $canGift = $this->packageFeatureService->hasFeature($invitation, 'digital_gift');

        $existing = $invitation->settings;
        $extra = is_array($existing?->extra_settings) ? $existing->extra_settings : [];

        $textKeys = ['quote_source', 'event_greeting', 'event_intro', 'groom_address', 'bride_address'];
        foreach ($textKeys as $key) {
            if (array_key_exists($key, $data)) {
                $value = trim((string) ($data[$key] ?? ''));
                if ($value === '') {
                    unset($extra[$key]);
                } else {
                    $extra[$key] = $value;
                }
            }
        }

        $currentCover = isset($extra['cover_photo']) && is_string($extra['cover_photo'])
            ? $extra['cover_photo']
            : null;
        $isLocalCover = $currentCover !== null
            && ! str_starts_with($currentCover, 'http://')
            && ! str_starts_with($currentCover, 'https://');

        if ($coverPhoto) {
            if ($isLocalCover) {
                Storage::disk('public')->delete($currentCover);
            }
            $extra['cover_photo'] = $coverPhoto->store("invitations/{$invitation->id}/cover", 'public');
        } elseif (! empty($data['remove_cover_photo'])) {
            if ($isLocalCover) {
                Storage::disk('public')->delete($currentCover);
            }
            unset($extra['cover_photo']);
        }

        return InvitationSetting::updateOrCreate(
            ['invitation_id' => $invitation->id],
            [
                'show_countdown' => (bool) ($data['show_countdown'] ?? false),
                'show_story' => (bool) ($data['show_story'] ?? false),
                'show_gallery' => (bool) ($data['show_gallery'] ?? false),
                'show_rsvp' => $canRsvp && (bool) ($data['show_rsvp'] ?? false),
                'show_comments' => $canGuestbook && (bool) ($data['show_comments'] ?? false),
                'show_gift' => $canGift && (bool) ($data['show_gift'] ?? false),
                'show_guest_name' => (bool) ($data['show_guest_name'] ?? false),
                'opening_text' => $data['opening_text'] ?? null,
                'closing_text' => $data['closing_text'] ?? null,
                'extra_settings' => $extra === [] ? null : $extra,
            ]
        );
    }
}

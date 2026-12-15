<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\Invitation;
use App\Models\Package;
use App\Models\Template;
use App\Models\User;

class PackageFeatureService
{
    /**
     * Daftar definisi fitur standar paket.
     *
     * @return array<string, array{label: string, type: string, default: string}>
     */
    public function featureDefinitions(): array
    {
        return [
            'max_invitations' => ['label' => 'Maksimal Undangan', 'type' => 'integer', 'default' => '1'],
            'max_gallery' => ['label' => 'Maksimal Foto Galeri', 'type' => 'integer', 'default' => '3'],
            'max_guests' => ['label' => 'Maksimal Tamu', 'type' => 'integer', 'default' => '25'],
            'rsvp' => ['label' => 'Fitur RSVP', 'type' => 'boolean', 'default' => '1'],
            'guestbook' => ['label' => 'Fitur Ucapan (Guestbook)', 'type' => 'boolean', 'default' => '1'],
            'digital_gift' => ['label' => 'Fitur Digital Gift', 'type' => 'boolean', 'default' => '0'],
            'music' => ['label' => 'Fitur Musik Latar', 'type' => 'boolean', 'default' => '0'],
            'qr_code' => ['label' => 'QR Code Tamu', 'type' => 'boolean', 'default' => '0'],
            'premium_templates' => ['label' => 'Akses Template Premium', 'type' => 'boolean', 'default' => '0'],
            'custom_branding' => ['label' => 'Custom Branding', 'type' => 'boolean', 'default' => '0'],
        ];
    }

    /**
     * @return array<string, int|bool|string>
     */
    public function buildFeaturesSnapshot(Package $package): array
    {
        $package->loadMissing('features');
        $raw = $package->features->keyBy('feature_key');
        $snapshot = [];

        foreach ($this->featureDefinitions() as $key => $meta) {
            $item = $raw->get($key);
            $value = $item ? $item->feature_value : $meta['default'];
            $snapshot[$key] = $this->castValue($value, $meta['type']);
        }

        return $snapshot;
    }

    /**
     * @return array<string, mixed>
     */
    public function buildOrderPackageSnapshot(Package $package): array
    {
        return [
            'id' => $package->id,
            'name' => $package->name,
            'slug' => $package->slug,
            'price' => (float) $package->price,
            'duration_days' => $package->duration_days,
            'features' => $this->buildFeaturesSnapshot($package),
        ];
    }

    /**
     * @return array<string, int|bool|string>
     */
    public function resolveInvitationFeatures(Invitation $invitation): array
    {
        $subscription = $invitation->activeSubscription()->first();

        if (
            $subscription
            && $subscription->status === SubscriptionStatus::Active
            && ($subscription->end_at === null || $subscription->end_at->isFuture())
            && is_array($subscription->features_snapshot)
        ) {
            return $subscription->features_snapshot;
        }

        $freePackage = $this->getDefaultFreePackage();

        return $freePackage ? $this->buildFeaturesSnapshot($freePackage) : $this->defaultFeatures();
    }

    public function hasFeature(Invitation $invitation, string $featureKey): bool
    {
        $features = $this->resolveInvitationFeatures($invitation);

        return (bool) ($features[$featureKey] ?? false);
    }

    public function getLimit(Invitation $invitation, string $featureKey, int $default = 0): int
    {
        $features = $this->resolveInvitationFeatures($invitation);

        return (int) ($features[$featureKey] ?? $default);
    }

    public function getUserMaxInvitations(User $user): int
    {
        $activeMax = $user->subscriptions()
            ->where('status', SubscriptionStatus::Active->value)
            ->where(function ($q) {
                $q->whereNull('end_at')->orWhere('end_at', '>', now());
            })
            ->get()
            ->max(fn ($sub) => (int) ($sub->features_snapshot['max_invitations'] ?? 1));

        if ($activeMax !== null) {
            return (int) $activeMax;
        }

        $freePackage = $this->getDefaultFreePackage();

        return $freePackage
            ? (int) ($this->buildFeaturesSnapshot($freePackage)['max_invitations'] ?? 1)
            : 1;
    }

    public function canUseTemplateForInvitation(?Invitation $invitation, Template $template): bool
    {
        if ($template->minimum_package_id === null) {
            return true;
        }

        $template->loadMissing('minimumPackage');
        $minPackage = $template->minimumPackage;
        if (! $minPackage || (float) $minPackage->price <= 0) {
            return true;
        }

        if (! $invitation) {
            return false;
        }

        return $this->hasFeature($invitation, 'premium_templates');
    }

    public function getDefaultFreePackage(): ?Package
    {
        return Package::query()
            ->with('features')
            ->where('status', 'active')
            ->orderBy('price')
            ->orderBy('sort_order')
            ->first();
    }

    /**
     * @return array<string, int|bool|string>
     */
    private function defaultFeatures(): array
    {
        $defaults = [];
        foreach ($this->featureDefinitions() as $key => $meta) {
            $defaults[$key] = $this->castValue($meta['default'], $meta['type']);
        }

        return $defaults;
    }

    private function castValue(mixed $value, string $type): int|bool|string
    {
        return match ($type) {
            'integer' => (int) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            default => (string) $value,
        };
    }
}

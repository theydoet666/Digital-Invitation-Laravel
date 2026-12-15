<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\PackageFeature;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'Free',
                'slug' => 'free',
                'description' => 'Paket awal untuk mencoba pembuatan undangan digital.',
                'price' => 0,
                'duration_days' => 14,
                'sort_order' => 1,
                'features' => [
                    ['key' => 'max_invitations', 'value' => '1', 'type' => 'integer'],
                    ['key' => 'max_gallery', 'value' => '3', 'type' => 'integer'],
                    ['key' => 'max_guests', 'value' => '25', 'type' => 'integer'],
                    ['key' => 'rsvp', 'value' => '1', 'type' => 'boolean'],
                    ['key' => 'guestbook', 'value' => '1', 'type' => 'boolean'],
                    ['key' => 'digital_gift', 'value' => '0', 'type' => 'boolean'],
                    ['key' => 'music', 'value' => '0', 'type' => 'boolean'],
                    ['key' => 'qr_code', 'value' => '0', 'type' => 'boolean'],
                    ['key' => 'premium_templates', 'value' => '0', 'type' => 'boolean'],
                    ['key' => 'custom_branding', 'value' => '0', 'type' => 'boolean'],
                ],
            ],
            [
                'name' => 'Basic',
                'slug' => 'basic',
                'description' => 'Paket standar untuk undangan pernikahan personal dengan galeri dan musik.',
                'price' => 99000,
                'duration_days' => 90,
                'sort_order' => 2,
                'features' => [
                    ['key' => 'max_invitations', 'value' => '1', 'type' => 'integer'],
                    ['key' => 'max_gallery', 'value' => '10', 'type' => 'integer'],
                    ['key' => 'max_guests', 'value' => '200', 'type' => 'integer'],
                    ['key' => 'rsvp', 'value' => '1', 'type' => 'boolean'],
                    ['key' => 'guestbook', 'value' => '1', 'type' => 'boolean'],
                    ['key' => 'digital_gift', 'value' => '1', 'type' => 'boolean'],
                    ['key' => 'music', 'value' => '1', 'type' => 'boolean'],
                    ['key' => 'qr_code', 'value' => '0', 'type' => 'boolean'],
                    ['key' => 'premium_templates', 'value' => '0', 'type' => 'boolean'],
                    ['key' => 'custom_branding', 'value' => '0', 'type' => 'boolean'],
                ],
            ],
            [
                'name' => 'Premium',
                'slug' => 'premium',
                'description' => 'Paket lengkap dengan template premium, QR code tamu, dan kuota lebih besar.',
                'price' => 199000,
                'duration_days' => 365,
                'sort_order' => 3,
                'features' => [
                    ['key' => 'max_invitations', 'value' => '3', 'type' => 'integer'],
                    ['key' => 'max_gallery', 'value' => '25', 'type' => 'integer'],
                    ['key' => 'max_guests', 'value' => '1000', 'type' => 'integer'],
                    ['key' => 'rsvp', 'value' => '1', 'type' => 'boolean'],
                    ['key' => 'guestbook', 'value' => '1', 'type' => 'boolean'],
                    ['key' => 'digital_gift', 'value' => '1', 'type' => 'boolean'],
                    ['key' => 'music', 'value' => '1', 'type' => 'boolean'],
                    ['key' => 'qr_code', 'value' => '1', 'type' => 'boolean'],
                    ['key' => 'premium_templates', 'value' => '1', 'type' => 'boolean'],
                    ['key' => 'custom_branding', 'value' => '1', 'type' => 'boolean'],
                ],
            ],
        ];

        foreach ($packages as $pkgData) {
            $features = $pkgData['features'];
            unset($pkgData['features']);

            $package = Package::updateOrCreate(
                ['slug' => $pkgData['slug']],
                array_merge($pkgData, ['status' => 'active'])
            );

            foreach ($features as $feature) {
                PackageFeature::updateOrCreate(
                    [
                        'package_id' => $package->id,
                        'feature_key' => $feature['key'],
                    ],
                    [
                        'feature_value' => $feature['value'],
                        'value_type' => $feature['type'],
                    ]
                );
            }
        }
    }
}

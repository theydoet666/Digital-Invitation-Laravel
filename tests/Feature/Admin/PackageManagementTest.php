<?php

namespace Tests\Feature\Admin;

use App\Enums\SubscriptionStatus;
use App\Models\Invitation;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\Template;
use App\Models\User;
use App\Services\PackageFeatureService;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackageManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_package_with_dynamic_features(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.packages.store'), [
                'name' => 'Gold',
                'price' => 299000,
                'duration_days' => 365,
                'status' => 'active',
                'sort_order' => 4,
                'features' => [
                    'max_invitations' => 5,
                    'max_gallery' => 30,
                    'max_guests' => 2000,
                    'rsvp' => '1',
                    'guestbook' => '1',
                    'digital_gift' => '1',
                    'music' => '1',
                    'qr_code' => '1',
                    'premium_templates' => '1',
                    'custom_branding' => '1',
                ],
            ])
            ->assertRedirect(route('admin.packages.index'));

        $package = Package::where('slug', 'gold')->firstOrFail();
        $this->assertSame('299000.00', $package->price);
        $this->assertDatabaseHas('package_features', [
            'package_id' => $package->id,
            'feature_key' => 'max_guests',
            'feature_value' => '2000',
        ]);
    }

    public function test_package_feature_service_reads_snapshot_and_is_unaffected_by_package_updates(): void
    {
        $this->seed(PackageSeeder::class);

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $premium = Package::where('slug', 'premium')->firstOrFail();
        $freeTemplate = Template::factory()->create(['minimum_package_id' => null]);
        $premiumTemplate = Template::factory()->create(['minimum_package_id' => $premium->id]);

        $invitation = Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $freeTemplate->id,
        ]);

        $featureService = app(PackageFeatureService::class);

        // Tanpa subscription aktif, jatuh ke paket Free (max_gallery = 3, qr_code = false)
        $this->assertSame(3, $featureService->getLimit($invitation, 'max_gallery'));
        $this->assertFalse($featureService->hasFeature($invitation, 'qr_code'));
        $this->assertFalse($featureService->canUseTemplateForInvitation($invitation, $premiumTemplate));

        // Aktifkan subscription dengan snapshot Premium saat pembelian
        $snapshot = $featureService->buildFeaturesSnapshot($premium);
        $subscription = Subscription::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'package_id' => $premium->id,
            'start_at' => now(),
            'end_at' => now()->addDays(365),
            'status' => SubscriptionStatus::Active,
            'price_snapshot' => $premium->price,
            'features_snapshot' => $snapshot,
        ]);

        $this->assertSame(25, $featureService->getLimit($invitation, 'max_gallery'));
        $this->assertTrue($featureService->hasFeature($invitation, 'qr_code'));
        $this->assertTrue($featureService->canUseTemplateForInvitation($invitation, $premiumTemplate));

        // Admin mengubah harga dan limit paket Premium di database
        $this->actingAs($admin)->put(route('admin.packages.update', $premium), [
            'name' => 'Premium',
            'slug' => 'premium',
            'price' => 450000,
            'duration_days' => 180,
            'status' => 'active',
            'sort_order' => 3,
            'features' => [
                'max_invitations' => 1,
                'max_gallery' => 5,
                'max_guests' => 100,
                'rsvp' => '1',
                'guestbook' => '1',
            ],
        ])->assertRedirect(route('admin.packages.index'));

        // Snapshot historis pada subscription yang sudah dibeli tetap 199000 & max_gallery 25
        $subscription->refresh();
        $this->assertSame('199000.00', $subscription->price_snapshot);
        $this->assertSame(25, $featureService->getLimit($invitation, 'max_gallery'));
    }

    public function test_customer_cannot_access_package_management(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.packages.index'))
            ->assertForbidden();
    }
}

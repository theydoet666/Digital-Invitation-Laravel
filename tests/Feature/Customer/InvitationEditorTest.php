<?php

namespace Tests\Feature\Customer;

use App\Enums\SubscriptionStatus;
use App\Models\Invitation;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\Template;
use App\Models\User;
use App\Services\PackageFeatureService;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvitationEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_save_couple_event_story_and_settings(): void
    {
        $this->seed(PackageSeeder::class);
        Storage::fake('public');

        $customer = User::factory()->create();
        $template = Template::factory()->create(['minimum_package_id' => null]);
        $invitation = Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
        ]);

        $this->actingAs($customer)
            ->put(route('customer.invitations.editor.couple', $invitation), [
                'groom_name' => 'Andi Pratama',
                'groom_nickname' => 'Andi',
                'groom_father' => 'Bapak Andi',
                'groom_mother' => 'Ibu Andi',
                'groom_photo' => UploadedFile::fake()->image('groom.jpg'),
                'bride_name' => 'Sari Lestari',
                'bride_nickname' => 'Sari',
                'bride_photo' => UploadedFile::fake()->image('bride.jpg'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('invitation_couples', [
            'invitation_id' => $invitation->id,
            'groom_name' => 'Andi Pratama',
            'bride_name' => 'Sari Lestari',
        ]);

        $this->actingAs($customer)
            ->post(route('customer.invitations.editor.events.store', $invitation), [
                'event_name' => 'Akad Nikah',
                'event_date' => '2027-06-15',
                'start_time' => '09:00',
                'end_time' => '11:00',
                'timezone' => 'Asia/Jakarta',
                'venue_name' => 'Masjid Agung',
                'address' => 'Jl. Merdeka No. 1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('invitation_events', [
            'invitation_id' => $invitation->id,
            'event_name' => 'Akad Nikah',
        ]);

        $this->actingAs($customer)
            ->post(route('customer.invitations.editor.stories.store', $invitation), [
                'title' => 'Pertama Bertemu',
                'story_date' => '2022',
                'description' => 'Bertemu di kampus.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('invitation_stories', [
            'invitation_id' => $invitation->id,
            'title' => 'Pertama Bertemu',
        ]);
    }

    public function test_gallery_limit_and_feature_gates_are_enforced_by_backend(): void
    {
        $this->seed(PackageSeeder::class); // Free: max_gallery=3, music=0, digital_gift=0
        Storage::fake('public');

        $customer = User::factory()->create();
        $template = Template::factory()->create(['minimum_package_id' => null]);
        $invitation = Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
        ]);

        // Upload 3 foto diperbolehkan
        for ($i = 1; $i <= 3; $i++) {
            $this->actingAs($customer)
                ->post(route('customer.invitations.editor.gallery.store', $invitation), [
                    'image' => UploadedFile::fake()->image("photo{$i}.jpg"),
                    'caption' => "Foto {$i}",
                ])
                ->assertRedirect();
        }

        // Foto ke-4 ditolak backend
        $this->actingAs($customer)
            ->post(route('customer.invitations.editor.gallery.store', $invitation), [
                'image' => UploadedFile::fake()->image('photo4.jpg'),
            ])
            ->assertSessionHasErrors('image');

        // Digital gift ditolak pada paket Free
        $this->actingAs($customer)
            ->post(route('customer.invitations.editor.accounts.store', $invitation), [
                'bank_name' => 'BCA',
                'account_number' => '1234567890',
                'account_holder' => 'Andi Pratama',
            ])
            ->assertSessionHasErrors('bank_name');

        // Aktifkan paket Premium -> Digital gift diizinkan
        $premium = Package::where('slug', 'premium')->firstOrFail();
        Subscription::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'package_id' => $premium->id,
            'start_at' => now(),
            'end_at' => now()->addDays(365),
            'status' => SubscriptionStatus::Active,
            'price_snapshot' => $premium->price,
            'features_snapshot' => app(PackageFeatureService::class)->buildFeaturesSnapshot($premium),
        ]);

        $this->actingAs($customer)
            ->post(route('customer.invitations.editor.accounts.store', $invitation), [
                'bank_name' => 'BCA',
                'account_number' => '1234567890',
                'account_holder' => 'Andi Pratama',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('invitation_accounts', [
            'invitation_id' => $invitation->id,
            'bank_name' => 'BCA',
        ]);
    }

    public function test_other_customer_cannot_edit_foreign_invitation(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $template = Template::factory()->create();
        $invitation = Invitation::factory()->create([
            'user_id' => $owner->id,
            'template_id' => $template->id,
        ]);

        $this->actingAs($intruder)
            ->get(route('customer.invitations.editor', $invitation))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->put(route('customer.invitations.editor.couple', $invitation), [
                'groom_name' => 'Intruder',
                'bride_name' => 'Intruder',
            ])
            ->assertForbidden();
    }
}

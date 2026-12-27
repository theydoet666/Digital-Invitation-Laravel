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

    public function test_owner_can_manage_editorial_extra_settings_and_cover_photo(): void
    {
        $this->seed(PackageSeeder::class);
        Storage::fake('public');

        $customer = User::factory()->create();
        $template = Template::factory()->create(['minimum_package_id' => null]);
        $invitation = Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
        ]);

        $invitation->settings()->create([
            'extra_settings' => ['custom_existing_key' => 'keep-me'],
        ]);

        // Upload foto cover + simpan field teks editorial
        $this->actingAs($customer)
            ->put(route('customer.invitations.editor.settings', $invitation), [
                'show_countdown' => '1',
                'show_story' => '1',
                'show_gallery' => '1',
                'show_guest_name' => '1',
                'opening_text' => 'Semoga berbahagia selalu.',
                'closing_text' => 'Terima kasih atas kehadirannya.',
                'cover_photo' => UploadedFile::fake()->image('cover-1.jpg'),
                'quote_source' => 'RG VEDA X.85.42',
                'event_greeting' => 'Om Swastiastu',
                'event_intro' => 'Kami mengundang Anda menghadiri acara pernikahan kami:',
                'groom_address' => 'Jl. I Gusti Ngurah Rai No. 3, Mengwi',
                'bride_address' => 'Jl. Gadung I, Br. Belulang Kapal',
            ])
            ->assertRedirect(route('customer.invitations.editor', ['invitation' => $invitation, 'tab' => 'settings']));

        $invitation->refresh();
        $extra = $invitation->settings->extra_settings;
        $firstCoverPath = $extra['cover_photo'] ?? null;

        $this->assertNotNull($firstCoverPath);
        Storage::disk('public')->assertExists($firstCoverPath);
        $this->assertSame('keep-me', $extra['custom_existing_key']);
        $this->assertSame('RG VEDA X.85.42', $extra['quote_source']);
        $this->assertSame('Om Swastiastu', $extra['event_greeting']);
        $this->assertSame('Kami mengundang Anda menghadiri acara pernikahan kami:', $extra['event_intro']);
        $this->assertSame('Jl. I Gusti Ngurah Rai No. 3, Mengwi', $extra['groom_address']);
        $this->assertSame('Jl. Gadung I, Br. Belulang Kapal', $extra['bride_address']);

        // Pastikan tab settings menampilkan field dan nilai tersimpan
        $this->actingAs($customer)
            ->get(route('customer.invitations.editor', ['invitation' => $invitation, 'tab' => 'settings']))
            ->assertOk()
            ->assertSee('RG VEDA X.85.42')
            ->assertSee('Om Swastiastu')
            ->assertSee('Hapus foto cover saat ini');

        // Ganti foto cover -> foto lama harus dihapus
        $this->actingAs($customer)
            ->put(route('customer.invitations.editor.settings', $invitation), [
                'cover_photo' => UploadedFile::fake()->image('cover-2.jpg'),
                'quote_source' => '',
                'event_greeting' => 'Om Swastiastu',
            ])
            ->assertRedirect();

        $invitation->refresh();
        $extraAfterReplace = $invitation->settings->extra_settings;
        $secondCoverPath = $extraAfterReplace['cover_photo'] ?? null;

        $this->assertNotNull($secondCoverPath);
        $this->assertNotSame($firstCoverPath, $secondCoverPath);
        Storage::disk('public')->assertMissing($firstCoverPath);
        Storage::disk('public')->assertExists($secondCoverPath);
        $this->assertArrayNotHasKey('quote_source', $extraAfterReplace);
        $this->assertSame('keep-me', $extraAfterReplace['custom_existing_key']);

        // Hapus foto cover via checkbox
        $this->actingAs($customer)
            ->put(route('customer.invitations.editor.settings', $invitation), [
                'remove_cover_photo' => '1',
            ])
            ->assertRedirect();

        $invitation->refresh();
        $extraAfterRemove = $invitation->settings->extra_settings;

        Storage::disk('public')->assertMissing($secondCoverPath);
        $this->assertArrayNotHasKey('cover_photo', $extraAfterRemove);
        $this->assertSame('keep-me', $extraAfterRemove['custom_existing_key']);
    }
}

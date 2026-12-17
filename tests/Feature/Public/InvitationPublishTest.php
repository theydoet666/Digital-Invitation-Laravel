<?php

namespace Tests\Feature\Public;

use App\Enums\CommentStatus;
use App\Enums\InvitationStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserStatus;
use App\Models\Invitation;
use App\Models\InvitationComment;
use App\Models\InvitationCouple;
use App\Models\InvitationEvent;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\Template;
use App\Models\User;
use App\Services\InvitationPublishService;
use App\Services\PackageFeatureService;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationPublishTest extends TestCase
{
    use RefreshDatabase;

    private function makeCompleteInvitation(User $customer, array $overrides = []): Invitation
    {
        $template = Template::factory()->create([
            'status' => 'active',
            'minimum_package_id' => null,
            'view_path' => 'templates.elegant-01.index',
        ]);

        $invitation = Invitation::factory()->create(array_merge([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'title' => 'Andi & Sari',
            'slug' => 'andi-sari',
            'status' => InvitationStatus::Draft,
        ], $overrides));

        InvitationCouple::create([
            'invitation_id' => $invitation->id,
            'groom_name' => 'Andi Pratama',
            'bride_name' => 'Sari Lestari',
        ]);

        InvitationEvent::create([
            'invitation_id' => $invitation->id,
            'event_name' => 'Akad Nikah',
            'event_date' => '2027-07-20',
            'start_time' => '09:00',
            'timezone' => 'Asia/Jakarta',
            'venue_name' => 'Masjid Agung',
            'address' => 'Jl. Merdeka No. 1',
        ]);

        return $invitation;
    }

    public function test_customer_can_publish_unpublish_and_draft_is_not_public(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();
        $invitation = $this->makeCompleteInvitation($customer);

        InvitationComment::create([
            'invitation_id' => $invitation->id,
            'guest_name' => 'Budi',
            'message' => 'Selamat menempuh hidup baru!',
            'status' => CommentStatus::Approved,
            'approved_at' => now(),
        ]);
        InvitationComment::create([
            'invitation_id' => $invitation->id,
            'guest_name' => 'Spammer',
            'message' => 'Ucapan belum dimoderasi',
            'status' => CommentStatus::Pending,
        ]);

        // Draft tidak boleh terlihat publik
        $this->get('/andi-sari')->assertNotFound();

        // Preview privat owner menampilkan banner pratinjau
        $this->actingAs($customer)
            ->get(route('customer.invitations.preview', $invitation))
            ->assertOk()
            ->assertSee('Mode Pratinjau Privat');

        // Halaman detail menampilkan checklist syarat publikasi yang terpenuhi
        $this->actingAs($customer)
            ->get(route('customer.invitations.show', $invitation))
            ->assertOk()
            ->assertSee('Syarat Publikasi')
            ->assertSee('Semua syarat terpenuhi');

        // Publish oleh owner
        $this->actingAs($customer)
            ->post(route('customer.invitations.publish', $invitation))
            ->assertRedirect(route('customer.invitations.show', $invitation))
            ->assertSessionHas('success');

        $invitation->refresh();
        $this->assertSame(InvitationStatus::Published, $invitation->status);
        $this->assertNotNull($invitation->published_at);
        $this->assertNull($invitation->expired_at);

        // Halaman publik tampil dan hanya menampilkan ucapan approved
        $this->get('/andi-sari')
            ->assertOk()
            ->assertSee('Andi Pratama')
            ->assertSee('Sari Lestari')
            ->assertSee('Akad Nikah')
            ->assertSee('Selamat menempuh hidup baru!')
            ->assertDontSee('Ucapan belum dimoderasi')
            ->assertDontSee('Mode Pratinjau Privat');

        // Unpublish oleh owner
        $this->actingAs($customer)
            ->post(route('customer.invitations.unpublish', $invitation))
            ->assertRedirect(route('customer.invitations.show', $invitation))
            ->assertSessionHas('success');

        $invitation->refresh();
        $this->assertSame(InvitationStatus::Draft, $invitation->status);
        $this->assertNull($invitation->published_at);
        $this->assertNull($invitation->expired_at);

        $this->get('/andi-sari')->assertNotFound();
    }

    public function test_publish_fails_when_required_data_is_missing(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();
        $template = Template::factory()->create(['status' => 'active', 'minimum_package_id' => null]);

        $invitation = Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'title' => 'Andi & Sari',
            'slug' => 'andi-sari',
            'status' => InvitationStatus::Draft,
        ]);

        // Tanpa data mempelai dan acara
        $this->actingAs($customer)
            ->post(route('customer.invitations.publish', $invitation))
            ->assertSessionHasErrors('publish');
        $this->assertSame(InvitationStatus::Draft, $invitation->fresh()->status);

        $this->actingAs($customer)
            ->get(route('customer.invitations.show', $invitation))
            ->assertOk()
            ->assertSee('Data mempelai pria dan wanita wajib dilengkapi.')
            ->assertSee('Minimal satu acara wajib ditambahkan');

        // Hanya data mempelai, acara belum ada
        InvitationCouple::create([
            'invitation_id' => $invitation->id,
            'groom_name' => 'Andi Pratama',
            'bride_name' => 'Sari Lestari',
        ]);

        $this->actingAs($customer)
            ->post(route('customer.invitations.publish', $invitation))
            ->assertSessionHasErrors('publish');
        $this->assertSame(InvitationStatus::Draft, $invitation->fresh()->status);

        // Lengkapi acara -> publish berhasil
        InvitationEvent::create([
            'invitation_id' => $invitation->id,
            'event_name' => 'Akad Nikah',
            'event_date' => '2027-07-20',
            'start_time' => '09:00',
            'timezone' => 'Asia/Jakarta',
            'venue_name' => 'Masjid Agung',
            'address' => 'Jl. Merdeka No. 1',
        ]);

        $this->actingAs($customer)
            ->post(route('customer.invitations.publish', $invitation))
            ->assertRedirect(route('customer.invitations.show', $invitation));

        $this->assertSame(InvitationStatus::Published, $invitation->fresh()->status);
    }

    public function test_publish_rejects_inactive_or_non_whitelisted_template(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();

        $inactiveTemplate = Template::factory()->create([
            'status' => 'inactive',
            'minimum_package_id' => null,
            'view_path' => 'templates.elegant-01.index',
        ]);
        $inactiveInvitation = $this->makeCompleteInvitation($customer, [
            'template_id' => $inactiveTemplate->id,
            'slug' => 'template-nonaktif',
        ]);

        $this->actingAs($customer)
            ->post(route('customer.invitations.publish', $inactiveInvitation))
            ->assertSessionHasErrors('publish');
        $this->assertSame(InvitationStatus::Draft, $inactiveInvitation->fresh()->status);

        $invalidViewTemplate = Template::factory()->create([
            'status' => 'active',
            'minimum_package_id' => null,
            'view_path' => 'layouts.admin',
        ]);
        $invalidViewInvitation = $this->makeCompleteInvitation($customer, [
            'template_id' => $invalidViewTemplate->id,
            'slug' => 'template-tidak-valid',
        ]);

        $this->actingAs($customer)
            ->post(route('customer.invitations.publish', $invalidViewInvitation))
            ->assertSessionHasErrors('publish');
        $this->assertSame(InvitationStatus::Draft, $invalidViewInvitation->fresh()->status);
    }

    public function test_premium_template_requires_active_subscription_and_publish_sets_expiry(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();
        $premiumPackage = Package::where('slug', 'premium')->firstOrFail();
        $basicPackage = Package::where('slug', 'basic')->firstOrFail();
        $featureService = app(PackageFeatureService::class);

        $premiumTemplate = Template::factory()->create([
            'status' => 'active',
            'minimum_package_id' => $premiumPackage->id,
            'view_path' => 'templates.luxury-01.index',
        ]);
        $invitation = $this->makeCompleteInvitation($customer, [
            'template_id' => $premiumTemplate->id,
            'slug' => 'premium-slug',
        ]);

        // Tanpa subscription aktif -> ditolak
        $this->actingAs($customer)
            ->post(route('customer.invitations.publish', $invitation))
            ->assertSessionHasErrors('publish');
        $this->assertSame(InvitationStatus::Draft, $invitation->fresh()->status);

        // Subscription Basic aktif tidak mendukung template premium
        $subscription = Subscription::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'package_id' => $basicPackage->id,
            'start_at' => now()->subDay(),
            'end_at' => now()->addDays(90),
            'status' => SubscriptionStatus::Active,
            'price_snapshot' => $basicPackage->price,
            'features_snapshot' => $featureService->buildFeaturesSnapshot($basicPackage),
        ]);

        $this->actingAs($customer)
            ->post(route('customer.invitations.publish', $invitation))
            ->assertSessionHasErrors('publish');
        $this->assertSame(InvitationStatus::Draft, $invitation->fresh()->status);

        // Upgrade ke Premium aktif dan belum kedaluwarsa -> publish berhasil
        $endsAt = now()->addDays(365)->startOfSecond();
        $subscription->update([
            'package_id' => $premiumPackage->id,
            'end_at' => $endsAt,
            'price_snapshot' => $premiumPackage->price,
            'features_snapshot' => $featureService->buildFeaturesSnapshot($premiumPackage),
        ]);

        $this->actingAs($customer)
            ->post(route('customer.invitations.publish', $invitation))
            ->assertRedirect(route('customer.invitations.show', $invitation));

        $invitation->refresh();
        $this->assertSame(InvitationStatus::Published, $invitation->status);
        $this->assertNotNull($invitation->expired_at);
        $this->assertTrue($invitation->expired_at->equalTo($endsAt));

        // Subscription kedaluwarsa tidak dapat dipakai untuk publish ulang
        $invitation->update([
            'status' => InvitationStatus::Draft,
            'published_at' => null,
            'expired_at' => null,
        ]);
        $subscription->update(['end_at' => now()->subMinute()]);

        $this->actingAs($customer)
            ->post(route('customer.invitations.publish', $invitation))
            ->assertSessionHasErrors('publish');
        $this->assertSame(InvitationStatus::Draft, $invitation->fresh()->status);
    }

    public function test_publish_rejects_inactive_owner_and_reserved_or_invalid_slug(): void
    {
        $this->seed(PackageSeeder::class);

        $inactiveOwner = User::factory()->create(['status' => UserStatus::Inactive]);
        $inactiveInvitation = $this->makeCompleteInvitation($inactiveOwner, ['slug' => 'owner-nonaktif']);

        // Middleware active memblokir akun nonaktif sebelum mencapai controller
        $this->actingAs($inactiveOwner)
            ->post(route('customer.invitations.publish', $inactiveInvitation))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertSame(InvitationStatus::Draft, $inactiveInvitation->fresh()->status);

        // Service publish juga memeriksa status akun pemilik
        $publishErrors = app(InvitationPublishService::class)
            ->missingRequirements($inactiveInvitation->fresh());
        $this->assertContains(
            'Status akun pemilik undangan harus aktif untuk mempublikasikan undangan.',
            $publishErrors
        );

        $customer = User::factory()->create();

        $reservedInvitation = $this->makeCompleteInvitation($customer, ['slug' => 'dashboard']);
        $this->actingAs($customer)
            ->post(route('customer.invitations.publish', $reservedInvitation))
            ->assertSessionHasErrors('publish');
        $this->assertSame(InvitationStatus::Draft, $reservedInvitation->fresh()->status);

        $invalidSlugInvitation = $this->makeCompleteInvitation($customer, ['slug' => 'Bad Slug!']);
        $this->actingAs($customer)
            ->post(route('customer.invitations.publish', $invalidSlugInvitation))
            ->assertSessionHasErrors('publish');
        $this->assertSame(InvitationStatus::Draft, $invalidSlugInvitation->fresh()->status);
    }

    public function test_other_customer_cannot_publish_or_unpublish_and_admin_can_moderate(): void
    {
        $this->seed(PackageSeeder::class);
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $invitation = $this->makeCompleteInvitation($owner);

        // Customer lain tidak boleh publish
        $this->actingAs($otherCustomer)
            ->post(route('customer.invitations.publish', $invitation))
            ->assertForbidden();
        $this->assertSame(InvitationStatus::Draft, $invitation->fresh()->status);

        // Admin berwenang dapat preview privat undangan customer
        $this->actingAs($admin)
            ->get(route('admin.invitations.preview', $invitation))
            ->assertOk()
            ->assertSee('Andi &amp; Sari', false)
            ->assertSee('Mode Pratinjau Privat');

        // Owner publish
        $this->actingAs($owner)
            ->post(route('customer.invitations.publish', $invitation))
            ->assertRedirect(route('customer.invitations.show', $invitation));

        // Customer lain tidak boleh unpublish
        $this->actingAs($otherCustomer)
            ->post(route('customer.invitations.unpublish', $invitation))
            ->assertForbidden();
        $this->assertSame(InvitationStatus::Published, $invitation->fresh()->status);

        // Admin suspend -> hilang dari publik
        $this->actingAs($admin)
            ->post(route('admin.invitations.suspend', $invitation))
            ->assertRedirect();
        $this->assertSame(InvitationStatus::Suspended, $invitation->fresh()->status);
        $this->get('/andi-sari')->assertNotFound();

        // Admin expire undangan published lain
        $secondInvitation = $this->makeCompleteInvitation($owner, ['slug' => 'andi-sari-kedua']);
        $this->actingAs($owner)
            ->post(route('customer.invitations.publish', $secondInvitation))
            ->assertRedirect(route('customer.invitations.show', $secondInvitation));

        $this->actingAs($admin)
            ->post(route('admin.invitations.expire', $secondInvitation))
            ->assertRedirect();
        $this->assertSame(InvitationStatus::Expired, $secondInvitation->fresh()->status);
        $this->get('/andi-sari-kedua')->assertNotFound();
    }

    public function test_public_page_hides_expired_or_inactive_template_invitations(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();
        $invitation = $this->makeCompleteInvitation($customer);

        $this->actingAs($customer)
            ->post(route('customer.invitations.publish', $invitation))
            ->assertRedirect(route('customer.invitations.show', $invitation));

        // Template dinonaktifkan admin -> tidak tampil publik
        $invitation->template->update(['status' => 'inactive']);
        $this->get('/andi-sari')->assertNotFound();

        $invitation->template->update(['status' => 'active']);
        $this->get('/andi-sari')->assertOk();

        // expired_at sudah lewat -> tidak tampil publik
        $invitation->update(['expired_at' => now()->subMinute()]);
        $this->get('/andi-sari')->assertNotFound();

        $invitation->update(['expired_at' => now()->addDay()]);
        $this->get('/andi-sari')->assertOk();
    }

    public function test_public_route_does_not_shadow_explicit_routes(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/dashboard')->assertRedirect(route('login'));

        $customer = User::factory()->create();
        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk();
    }
}

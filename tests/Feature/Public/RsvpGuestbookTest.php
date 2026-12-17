<?php

namespace Tests\Feature\Public;

use App\Enums\AttendanceStatus;
use App\Enums\CommentStatus;
use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\InvitationComment;
use App\Models\InvitationGuest;
use App\Models\InvitationRsvp;
use App\Models\InvitationSetting;
use App\Models\Package;
use App\Models\PackageFeature;
use App\Models\Template;
use App\Models\User;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RsvpGuestbookTest extends TestCase
{
    use RefreshDatabase;

    private function makePublishedInvitation(
        User $customer,
        string $slug = 'andi-sari',
        array $settings = []
    ): Invitation {
        $template = Template::factory()->create([
            'status' => 'active',
            'minimum_package_id' => null,
            'view_path' => 'templates.elegant-01.index',
        ]);

        $invitation = Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'title' => 'Andi & Sari',
            'slug' => $slug,
            'status' => InvitationStatus::Published,
            'published_at' => now(),
        ]);

        InvitationSetting::create(array_merge([
            'invitation_id' => $invitation->id,
            'show_rsvp' => true,
            'show_comments' => true,
        ], $settings));

        return $invitation;
    }

    public function test_public_can_submit_rsvp_and_guest_relation_is_validated(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $invitation = $this->makePublishedInvitation($customer, 'andi-sari');
        $otherInvitation = $this->makePublishedInvitation($otherCustomer, 'undangan-lain');

        $guest = InvitationGuest::factory()->create([
            'invitation_id' => $invitation->id,
            'guest_name' => 'Budi Santoso',
        ]);
        $foreignGuest = InvitationGuest::factory()->create([
            'invitation_id' => $otherInvitation->id,
            'guest_name' => 'Tamu Undangan Lain',
        ]);

        // Token milik undangan lain ditolak dan tidak membuat RSVP
        $this->post(route('public.invitation.rsvp.store', ['slug' => 'andi-sari']), [
            'guest_name' => 'Budi Santoso',
            'attendance_status' => AttendanceStatus::Attending->value,
            'guest_count' => 2,
            'guest_token' => $foreignGuest->guest_token,
        ])->assertSessionHasErrorsIn('rsvp', ['guest_token']);

        $this->assertDatabaseCount('invitation_rsvps', 0);

        // RSVP hadir dengan link personal
        $this->post(route('public.invitation.rsvp.store', ['slug' => 'andi-sari']), [
            'guest_name' => 'Budi Santoso',
            'attendance_status' => AttendanceStatus::Attending->value,
            'guest_count' => 2,
            'message' => 'Siap hadir, semoga lancar.',
            'guest_token' => $guest->guest_token,
        ])->assertRedirect(
            route('public.invitation.show', ['slug' => 'andi-sari', 'to' => $guest->guest_token]).'#rsvp'
        )->assertSessionHas('success');

        $rsvp = InvitationRsvp::query()->firstOrFail();
        $this->assertSame($invitation->id, $rsvp->invitation_id);
        $this->assertSame($guest->id, $rsvp->guest_id);
        $this->assertSame(AttendanceStatus::Attending, $rsvp->attendance_status);
        $this->assertSame(2, $rsvp->guest_count);
        $this->assertSame('Siap hadir, semoga lancar.', $rsvp->message);
        $this->assertNotNull($rsvp->submitted_at);

        // RSVP tidak hadir tanpa link personal -> guest_id null, jumlah orang 0
        $this->post(route('public.invitation.rsvp.store', ['slug' => 'andi-sari']), [
            'guest_name' => 'Sari Lestari',
            'attendance_status' => AttendanceStatus::NotAttending->value,
            'message' => 'Berhalangan hadir.',
        ])->assertRedirect(route('public.invitation.show', ['slug' => 'andi-sari']).'#rsvp');

        $notAttending = InvitationRsvp::query()
            ->where('guest_name', 'Sari Lestari')
            ->firstOrFail();

        $this->assertNull($notAttending->guest_id);
        $this->assertSame(AttendanceStatus::NotAttending, $notAttending->attendance_status);
        $this->assertSame(0, $notAttending->guest_count);
        $this->assertNotNull($notAttending->submitted_at);
    }

    public function test_public_rsvp_and_guestbook_validation_and_honeypot(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();
        $this->makePublishedInvitation($customer, 'andi-sari');

        $this->post(route('public.invitation.rsvp.store', ['slug' => 'andi-sari']), [])
            ->assertSessionHasErrorsIn('rsvp', ['guest_name', 'attendance_status']);

        $this->post(route('public.invitation.rsvp.store', ['slug' => 'andi-sari']), [
            'guest_name' => 'Budi',
            'attendance_status' => AttendanceStatus::Attending->value,
            'guest_count' => 0,
        ])->assertSessionHasErrorsIn('rsvp', ['guest_count']);

        $this->post(route('public.invitation.rsvp.store', ['slug' => 'andi-sari']), [
            'guest_name' => 'Budi',
            'attendance_status' => AttendanceStatus::Attending->value,
            'guest_count' => 1,
            'website' => 'http://spam.example',
        ])->assertSessionHasErrorsIn('rsvp', ['website']);

        $this->post(route('public.invitation.guestbook.store', ['slug' => 'andi-sari']), [])
            ->assertSessionHasErrorsIn('guestbook', ['guest_name', 'message']);

        $this->post(route('public.invitation.guestbook.store', ['slug' => 'andi-sari']), [
            'guest_name' => 'Spammer',
            'message' => str_repeat('a', 1001),
            'website' => 'http://spam.example',
        ])->assertSessionHasErrorsIn('guestbook', ['message', 'website']);

        $this->assertDatabaseCount('invitation_rsvps', 0);
        $this->assertDatabaseCount('invitation_comments', 0);
    }

    public function test_public_rsvp_and_guestbook_are_rate_limited(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();
        $this->makePublishedInvitation($customer, 'andi-sari');

        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('public.invitation.rsvp.store', ['slug' => 'andi-sari']), [
                'guest_name' => 'Tamu RSVP '.$i,
                'attendance_status' => AttendanceStatus::Attending->value,
                'guest_count' => 1,
            ])->assertRedirect();
        }

        $this->post(route('public.invitation.rsvp.store', ['slug' => 'andi-sari']), [
            'guest_name' => 'Tamu Keenam',
            'attendance_status' => AttendanceStatus::Attending->value,
            'guest_count' => 1,
        ])->assertStatus(429);

        $this->assertDatabaseCount('invitation_rsvps', 5);

        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('public.invitation.guestbook.store', ['slug' => 'andi-sari']), [
                'guest_name' => 'Tamu Ucapan '.$i,
                'message' => 'Selamat menempuh hidup baru '.$i,
            ])->assertRedirect();
        }

        $this->post(route('public.invitation.guestbook.store', ['slug' => 'andi-sari']), [
            'guest_name' => 'Tamu Ucapan Keenam',
            'message' => 'Ucapan keenam yang harusnya ditolak rate limiter.',
        ])->assertStatus(429);

        $this->assertDatabaseCount('invitation_comments', 5);
    }

    public function test_guestbook_pending_is_hidden_until_approved_and_rejected_is_hidden(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();
        $invitation = $this->makePublishedInvitation($customer, 'andi-sari');
        $guest = InvitationGuest::factory()->create([
            'invitation_id' => $invitation->id,
            'guest_name' => 'Budi Santoso',
        ]);

        $message = 'Selamat menempuh hidup baru <script>alert(1)</script>';

        $this->post(route('public.invitation.guestbook.store', ['slug' => 'andi-sari']), [
            'guest_name' => 'Budi Santoso',
            'message' => $message,
            'guest_token' => $guest->guest_token,
        ])->assertRedirect(
            route('public.invitation.show', ['slug' => 'andi-sari', 'to' => $guest->guest_token]).'#guestbook'
        )->assertSessionHas('success');

        $comment = InvitationComment::query()->firstOrFail();
        $this->assertSame($invitation->id, $comment->invitation_id);
        $this->assertSame($guest->id, $comment->guest_id);
        $this->assertSame(CommentStatus::Pending, $comment->status);
        $this->assertNull($comment->approved_at);

        // Halaman publik memiliki form dengan CSRF dan belum menampilkan ucapan pending
        $this->get('/andi-sari')
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('Kirim Ucapan')
            ->assertDontSee('Selamat menempuh hidup baru');

        // Customer melihat ucapan di halaman rekap & moderasi dengan output ter-escape
        $this->actingAs($customer)
            ->get(route('customer.invitations.responses.index', $invitation))
            ->assertOk()
            ->assertSee('Selamat menempuh hidup baru')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee(e($message), false);

        // Setujui ucapan
        $this->actingAs($customer)
            ->post(route('customer.invitations.responses.comments.approve', [$invitation, $comment]))
            ->assertRedirect(route('customer.invitations.responses.index', $invitation))
            ->assertSessionHas('success');

        $comment->refresh();
        $this->assertSame(CommentStatus::Approved, $comment->status);
        $this->assertNotNull($comment->approved_at);

        $this->get('/andi-sari')
            ->assertOk()
            ->assertSee(e($message), false)
            ->assertDontSee('<script>alert(1)</script>', false);

        // Tolak ucapan yang sudah disetujui
        $this->actingAs($customer)
            ->post(route('customer.invitations.responses.comments.reject', [$invitation, $comment]))
            ->assertRedirect(route('customer.invitations.responses.index', $invitation))
            ->assertSessionHas('success');

        $comment->refresh();
        $this->assertSame(CommentStatus::Rejected, $comment->status);
        $this->assertNull($comment->approved_at);

        $this->get('/andi-sari')
            ->assertOk()
            ->assertDontSee('Selamat menempuh hidup baru');
    }

    public function test_customer_can_view_recap_filter_and_moderation_is_isolated(): void
    {
        $this->seed(PackageSeeder::class);
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $invitation = $this->makePublishedInvitation($owner, 'andi-sari');
        $secondInvitation = $this->makePublishedInvitation($owner, 'undangan-kedua');
        $otherInvitation = $this->makePublishedInvitation($otherCustomer, 'undangan-lain');

        $guest = InvitationGuest::factory()->create([
            'invitation_id' => $invitation->id,
            'guest_name' => 'Budi Santoso',
        ]);

        InvitationRsvp::create([
            'invitation_id' => $invitation->id,
            'guest_id' => $guest->id,
            'guest_name' => 'Budi Santoso',
            'attendance_status' => AttendanceStatus::Attending,
            'guest_count' => 3,
            'message' => 'Kami berempat akan hadir.',
            'submitted_at' => now(),
        ]);
        InvitationRsvp::create([
            'invitation_id' => $invitation->id,
            'guest_name' => 'Sari Lestari',
            'attendance_status' => AttendanceStatus::NotAttending,
            'guest_count' => 0,
            'message' => 'Tidak bisa hadir.',
            'submitted_at' => now(),
        ]);

        $pending = InvitationComment::create([
            'invitation_id' => $invitation->id,
            'guest_name' => 'Pengucap Pending',
            'message' => 'Ucapan pending yang perlu dimoderasi.',
            'status' => CommentStatus::Pending,
        ]);
        InvitationComment::create([
            'invitation_id' => $invitation->id,
            'guest_name' => 'Pengucap Approved',
            'message' => 'Ucapan approved yang sudah tampil.',
            'status' => CommentStatus::Approved,
            'approved_at' => now(),
        ]);
        InvitationComment::create([
            'invitation_id' => $invitation->id,
            'guest_name' => 'Pengucap Rejected',
            'message' => 'Ucapan rejected yang disembunyikan.',
            'status' => CommentStatus::Rejected,
        ]);

        $secondComment = InvitationComment::create([
            'invitation_id' => $secondInvitation->id,
            'guest_name' => 'Tamu Undangan Kedua',
            'message' => 'Komentar milik undangan kedua.',
            'status' => CommentStatus::Pending,
        ]);
        $otherComment = InvitationComment::create([
            'invitation_id' => $otherInvitation->id,
            'guest_name' => 'Tamu Tenant Lain',
            'message' => 'Komentar tenant lain.',
            'status' => CommentStatus::Pending,
        ]);

        // Rekap lengkap
        $this->actingAs($owner)
            ->get(route('customer.invitations.responses.index', $invitation))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Sari Lestari')
            ->assertSee('Ucapan pending yang perlu dimoderasi.')
            ->assertSee('Ucapan approved yang sudah tampil.')
            ->assertSee('Ucapan rejected yang disembunyikan.')
            ->assertViewHas('rsvpStats', function (array $stats) {
                return $stats['attending_submissions'] === 1
                    && $stats['not_attending_submissions'] === 1
                    && $stats['total_attending_guests'] === 3;
            })
            ->assertViewHas('commentStats', function (array $stats) {
                return $stats['total'] === 3
                    && $stats['pending'] === 1
                    && $stats['approved'] === 1
                    && $stats['rejected'] === 1;
            });

        // Filter RSVP hadir / tidak hadir
        $this->actingAs($owner)
            ->get(route('customer.invitations.responses.index', [
                'invitation' => $invitation,
                'attendance' => AttendanceStatus::Attending->value,
            ]))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Sari Lestari');

        $this->actingAs($owner)
            ->get(route('customer.invitations.responses.index', [
                'invitation' => $invitation,
                'attendance' => AttendanceStatus::NotAttending->value,
            ]))
            ->assertOk()
            ->assertSee('Sari Lestari')
            ->assertDontSee('Budi Santoso');

        // Filter status ucapan
        $this->actingAs($owner)
            ->get(route('customer.invitations.responses.index', [
                'invitation' => $invitation,
                'status' => CommentStatus::Pending->value,
            ]))
            ->assertOk()
            ->assertSee('Ucapan pending yang perlu dimoderasi.')
            ->assertDontSee('Ucapan approved yang sudah tampil.')
            ->assertDontSee('Ucapan rejected yang disembunyikan.');

        // Customer lain tidak boleh melihat/memoderasi
        $this->actingAs($otherCustomer)
            ->get(route('customer.invitations.responses.index', $invitation))
            ->assertForbidden();

        $this->actingAs($otherCustomer)
            ->post(route('customer.invitations.responses.comments.approve', [$invitation, $pending]))
            ->assertForbidden();

        $this->actingAs($otherCustomer)
            ->post(route('customer.invitations.responses.comments.reject', [$invitation, $pending]))
            ->assertForbidden();

        // Komentar undangan lain tidak boleh dimoderasi lewat undangan yang salah
        $this->actingAs($owner)
            ->post(route('customer.invitations.responses.comments.approve', [$invitation, $secondComment]))
            ->assertNotFound();

        $this->actingAs($owner)
            ->post(route('customer.invitations.responses.comments.approve', [$invitation, $otherComment]))
            ->assertNotFound();

        $this->assertSame(CommentStatus::Pending, $pending->fresh()->status);
        $this->assertSame(CommentStatus::Pending, $secondComment->fresh()->status);
        $this->assertSame(CommentStatus::Pending, $otherComment->fresh()->status);

        // Owner dapat memoderasi komentar undangannya sendiri
        $this->actingAs($owner)
            ->post(route('customer.invitations.responses.comments.approve', [$invitation, $pending]))
            ->assertRedirect(route('customer.invitations.responses.index', $invitation));
        $this->assertSame(CommentStatus::Approved, $pending->fresh()->status);
    }

    public function test_interactions_are_blocked_for_draft_inactive_settings_or_disabled_features(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();

        // Draft tidak dapat diakses publik
        $template = Template::factory()->create([
            'status' => 'active',
            'minimum_package_id' => null,
            'view_path' => 'templates.elegant-01.index',
        ]);
        $draft = Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'title' => 'Masih Draft',
            'slug' => 'masih-draft',
            'status' => InvitationStatus::Draft,
        ]);

        $this->post(route('public.invitation.rsvp.store', ['slug' => $draft->slug]), [
            'guest_name' => 'Budi',
            'attendance_status' => AttendanceStatus::Attending->value,
            'guest_count' => 1,
        ])->assertNotFound();

        $this->post(route('public.invitation.guestbook.store', ['slug' => $draft->slug]), [
            'guest_name' => 'Budi',
            'message' => 'Ucapan saat masih draft.',
        ])->assertNotFound();

        // Section disembunyikan lewat pengaturan undangan
        $this->makePublishedInvitation($customer, 'andi-sari', [
            'show_rsvp' => false,
            'show_comments' => false,
        ]);

        $this->post(route('public.invitation.rsvp.store', ['slug' => 'andi-sari']), [
            'guest_name' => 'Budi',
            'attendance_status' => AttendanceStatus::Attending->value,
            'guest_count' => 1,
        ])->assertForbidden();

        $this->post(route('public.invitation.guestbook.store', ['slug' => 'andi-sari']), [
            'guest_name' => 'Budi',
            'message' => 'Ucapan saat fitur disembunyikan.',
        ])->assertForbidden();

        $this->get('/andi-sari')
            ->assertOk()
            ->assertDontSee('Kirim RSVP')
            ->assertDontSee('Kirim Ucapan');

        // Fitur paket dimatikan pada paket Free
        $freePackage = Package::query()->where('slug', 'free')->firstOrFail();
        PackageFeature::query()
            ->where('package_id', $freePackage->id)
            ->whereIn('feature_key', ['rsvp', 'guestbook'])
            ->update(['feature_value' => '0']);

        $this->makePublishedInvitation($customer, 'tanpa-fitur', [
            'show_rsvp' => true,
            'show_comments' => true,
        ]);

        $this->post(route('public.invitation.rsvp.store', ['slug' => 'tanpa-fitur']), [
            'guest_name' => 'Budi',
            'attendance_status' => AttendanceStatus::Attending->value,
            'guest_count' => 1,
        ])->assertForbidden();

        $this->post(route('public.invitation.guestbook.store', ['slug' => 'tanpa-fitur']), [
            'guest_name' => 'Budi',
            'message' => 'Ucapan saat fitur paket tidak tersedia.',
        ])->assertForbidden();

        $this->get('/tanpa-fitur')
            ->assertOk()
            ->assertDontSee('Kirim RSVP')
            ->assertDontSee('Kirim Ucapan');

        $this->assertDatabaseCount('invitation_rsvps', 0);
        $this->assertDatabaseCount('invitation_comments', 0);
    }
}

<?php

namespace Tests\Feature\Customer;

use App\Enums\AttendanceStatus;
use App\Enums\CommentStatus;
use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\InvitationComment;
use App\Models\InvitationGuest;
use App\Models\InvitationRsvp;
use App\Models\InvitationView;
use App\Models\InvitationVisitor;
use App\Models\Template;
use App\Models\User;
use App\Services\AnalyticsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function createInvitation(User $customer, string $title): Invitation
    {
        $template = Template::factory()->create();

        return Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'title' => $title,
            'status' => InvitationStatus::Published,
            'published_at' => now(),
        ]);
    }

    private function addVisitor(
        Invitation $invitation,
        string $token,
        array $viewedAt
    ): InvitationVisitor {
        $visitor = InvitationVisitor::create([
            'invitation_id' => $invitation->id,
            'visitor_token' => hash('sha256', $token),
            'first_seen_at' => $viewedAt[0],
            'last_seen_at' => end($viewedAt),
            'visit_count' => count($viewedAt),
        ]);

        foreach ($viewedAt as $timestamp) {
            InvitationView::create([
                'invitation_id' => $invitation->id,
                'visitor_id' => $visitor->id,
                'viewed_at' => $timestamp,
                'metadata' => null,
            ]);
        }

        return $visitor;
    }

    private function addComment(
        Invitation $invitation,
        string $guestName,
        string $message,
        CommentStatus $status,
        string $createdAt,
        ?string $approvedAt = null
    ): void {
        $comment = InvitationComment::create([
            'invitation_id' => $invitation->id,
            'guest_name' => $guestName,
            'message' => $message,
            'status' => $status,
            'approved_at' => $approvedAt,
        ]);

        DB::table('invitation_comments')->where('id', $comment->id)->update([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    public function test_customer_analytics_aggregates_owned_invitations_and_filters_by_date(): void
    {
        $customerA = User::factory()->create();
        $customerB = User::factory()->create();

        $invitationA1 = $this->createInvitation($customerA, 'Undangan A Satu');
        $invitationA2 = $this->createInvitation($customerA, 'Undangan A Dua');
        $invitationB = $this->createInvitation($customerB, 'Undangan Rahasia B');

        // Visitor dengan token sama di dua undangan A dihitung 1 unique visitor global.
        $this->addVisitor($invitationA1, 'visitor-token-satu', [
            '2026-03-10 10:00:00',
            '2026-03-11 10:00:00',
        ]);
        $this->addVisitor($invitationA1, 'visitor-token-dua', ['2026-03-12 10:00:00']);
        $this->addVisitor($invitationA2, 'visitor-token-satu', ['2026-03-10 11:00:00']);

        // Di luar rentang dan milik customer lain tidak boleh ikut terhitung.
        $this->addVisitor($invitationA1, 'visitor-token-lama', ['2026-02-01 10:00:00']);
        $this->addVisitor($invitationB, 'visitor-token-b', [
            '2026-03-10 12:00:00',
            '2026-03-11 12:00:00',
            '2026-03-12 12:00:00',
        ]);

        InvitationGuest::factory()->count(3)->create(['invitation_id' => $invitationA1->id]);
        InvitationGuest::factory()->count(2)->create(['invitation_id' => $invitationA2->id]);
        InvitationGuest::factory()->count(4)->create(['invitation_id' => $invitationB->id]);

        InvitationRsvp::create([
            'invitation_id' => $invitationA1->id,
            'guest_name' => 'Tamu Hadir 1',
            'attendance_status' => AttendanceStatus::Attending,
            'guest_count' => 2,
            'submitted_at' => '2026-03-10 12:00:00',
        ]);
        InvitationRsvp::create([
            'invitation_id' => $invitationA1->id,
            'guest_name' => 'Tamu Hadir 2',
            'attendance_status' => AttendanceStatus::Attending,
            'guest_count' => 3,
            'submitted_at' => '2026-03-11 12:00:00',
        ]);
        InvitationRsvp::create([
            'invitation_id' => $invitationA1->id,
            'guest_name' => 'Tamu Tidak Hadir',
            'attendance_status' => AttendanceStatus::NotAttending,
            'guest_count' => 0,
            'submitted_at' => '2026-03-12 12:00:00',
        ]);
        InvitationRsvp::create([
            'invitation_id' => $invitationA1->id,
            'guest_name' => 'Tamu Lama',
            'attendance_status' => AttendanceStatus::Attending,
            'guest_count' => 5,
            'submitted_at' => '2026-02-01 12:00:00',
        ]);
        InvitationRsvp::create([
            'invitation_id' => $invitationB->id,
            'guest_name' => 'Tamu B',
            'attendance_status' => AttendanceStatus::Attending,
            'guest_count' => 9,
            'submitted_at' => '2026-03-10 12:00:00',
        ]);

        $this->addComment($invitationA1, 'Pengunjung 1', 'Ucapan approved', CommentStatus::Approved, '2026-03-10 12:30:00', '2026-03-10 13:00:00');
        $this->addComment($invitationA1, 'Pengunjung 2', 'Ucapan pending', CommentStatus::Pending, '2026-03-11 12:30:00');
        $this->addComment($invitationA1, 'Pengunjung 3', 'Ucapan rejected', CommentStatus::Rejected, '2026-03-12 12:30:00');
        $this->addComment($invitationA2, 'Pengunjung 4', 'Ucapan approved A2', CommentStatus::Approved, '2026-03-10 13:30:00', '2026-03-10 14:00:00');
        $this->addComment($invitationA1, 'Pengunjung Lama', 'Ucapan lama', CommentStatus::Approved, '2026-02-01 13:30:00', '2026-02-01 14:00:00');
        $this->addComment($invitationB, 'Pengunjung B', 'Ucapan B', CommentStatus::Approved, '2026-03-10 13:30:00', '2026-03-10 14:00:00');

        $analytics = app(AnalyticsService::class);
        $overview = $analytics->getCustomerOverview(
            $customerA,
            Carbon::parse('2026-03-01'),
            Carbon::parse('2026-03-31')
        );

        $stats = $overview['stats'];
        $this->assertSame(4, $stats['page_views']);
        $this->assertSame(2, $stats['unique_visitors']);
        $this->assertSame(2, $stats['rsvp_attending']);
        $this->assertSame(1, $stats['rsvp_not_attending']);
        $this->assertSame(5, $stats['attending_guests']);
        $this->assertSame(5, $stats['total_guests']);
        $this->assertSame(4, $stats['total_comments']);
        $this->assertSame(1, $stats['pending_comments']);
        $this->assertSame(2, $stats['approved_comments']);

        $this->assertCount(31, $overview['charts']['labels']);
        $this->assertSame(4, array_sum($overview['charts']['views']));
        $this->assertSame(2, $overview['charts']['views'][9]);
        $this->assertSame(1, $overview['charts']['views'][10]);
        $this->assertSame(1, $overview['charts']['views'][11]);
        $this->assertSame(1, $overview['charts']['unique_visitors'][9]);

        $this->assertSame(2, $overview['invitations']->total());
        $this->assertEqualsCanonicalizing(
            [$invitationA1->id, $invitationA2->id],
            $overview['invitations']->getCollection()->pluck('id')->all()
        );

        $rowA1 = $overview['invitations']->getCollection()->firstWhere('id', $invitationA1->id);
        $this->assertSame(3, $rowA1->analytics['page_views']);
        $this->assertSame(2, $rowA1->analytics['unique_visitors']);
        $this->assertSame(2, $rowA1->analytics['rsvp_attending']);
        $this->assertSame(1, $rowA1->analytics['rsvp_not_attending']);
        $this->assertSame(3, $rowA1->analytics['total_guests']);
        $this->assertSame(3, $rowA1->analytics['total_comments']);

        $rowA2 = $overview['invitations']->getCollection()->firstWhere('id', $invitationA2->id);
        $this->assertSame(1, $rowA2->analytics['page_views']);
        $this->assertSame(1, $rowA2->analytics['unique_visitors']);
        $this->assertSame(2, $rowA2->analytics['total_guests']);
        $this->assertSame(1, $rowA2->analytics['total_comments']);

        $april = $analytics->getCustomerOverview(
            $customerA,
            Carbon::parse('2026-04-01'),
            Carbon::parse('2026-04-30')
        );
        $this->assertSame(0, $april['stats']['page_views']);
        $this->assertSame(0, $april['stats']['unique_visitors']);
        $this->assertSame(0, $april['stats']['total_comments']);
        $this->assertSame(5, $april['stats']['total_guests']);
    }

    public function test_customer_analytics_page_is_isolated_by_owner(): void
    {
        $customerA = User::factory()->create();
        $customerB = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $invitationA = $this->createInvitation($customerA, 'Undangan Milik A');
        $invitationB = $this->createInvitation($customerB, 'Undangan Rahasia B');

        $this->addVisitor($invitationA, 'token-a', ['2026-03-10 10:00:00']);
        $this->addVisitor($invitationB, 'token-b', ['2026-03-10 10:00:00']);

        $response = $this->actingAs($customerA)->get(route('customer.analytics.index', [
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-31',
        ]));

        $response->assertOk();
        $response->assertSee('Undangan Milik A');
        $response->assertDontSee('Undangan Rahasia B');
        $response->assertSee('Tren Kunjungan Harian');
        $response->assertSee('Distribusi RSVP');

        $this->actingAs($customerA)
            ->get(route('customer.invitations.analytics', $invitationA))
            ->assertOk()
            ->assertSee('Undangan Milik A')
            ->assertSee('Catatan Metrik');

        $this->actingAs($customerA)
            ->get(route('customer.invitations.analytics', $invitationB))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('customer.analytics.index'))
            ->assertForbidden();

        $this->actingAs($customerA)
            ->get(route('customer.analytics.index', [
                'start_date' => '2026-03-31',
                'end_date' => '2026-03-01',
            ]))
            ->assertSessionHasErrors('end_date');
    }

    public function test_customer_analytics_invitation_table_is_paginated(): void
    {
        $customer = User::factory()->create();

        for ($i = 1; $i <= 12; $i++) {
            $this->createInvitation($customer, sprintf('Undangan Halaman %02d', $i));
        }

        $paginator = app(AnalyticsService::class)->getCustomerOverview(
            $customer,
            Carbon::parse('2026-03-01'),
            Carbon::parse('2026-03-31'),
            5
        )['invitations'];

        $this->assertSame(12, $paginator->total());
        $this->assertSame(5, $paginator->count());
        $this->assertSame(3, $paginator->lastPage());

        $response = $this->actingAs($customer)->get(route('customer.analytics.index', [
            'invitations_page' => 2,
        ]));

        $response->assertOk();
        $response->assertSee('Menampilkan 2 dari 12 undangan');
        $response->assertSee('invitations_page=1', false);
    }
}

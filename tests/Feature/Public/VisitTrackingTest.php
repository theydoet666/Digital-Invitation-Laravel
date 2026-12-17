<?php

namespace Tests\Feature\Public;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\InvitationView;
use App\Models\InvitationVisitor;
use App\Models\Template;
use App\Models\User;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function makePublishedInvitation(User $customer, string $slug = 'andi-sari'): Invitation
    {
        $template = Template::factory()->create([
            'status' => 'active',
            'minimum_package_id' => null,
            'view_path' => 'templates.elegant-01.index',
        ]);

        return Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'title' => 'Andi & Sari',
            'slug' => $slug,
            'status' => InvitationStatus::Published,
            'published_at' => now(),
        ]);
    }

    public function test_public_view_records_anonymous_visitor_without_raw_ip(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();
        $invitation = $this->makePublishedInvitation($customer);

        $response = $this->get(route('public.invitation.show', $invitation->slug));

        $response->assertOk();
        $response->assertCookie(config('analytics.cookie_name'));

        $this->assertDatabaseCount('invitation_visitors', 1);
        $this->assertDatabaseCount('invitation_views', 1);

        $visitor = InvitationVisitor::query()->firstOrFail();
        $view = InvitationView::query()->firstOrFail();

        $this->assertSame($invitation->id, $visitor->invitation_id);
        $this->assertSame(1, $visitor->visit_count);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $visitor->visitor_token);
        $this->assertNotNull($visitor->first_seen_at);
        $this->assertNotNull($visitor->last_seen_at);

        $this->assertSame($invitation->id, $view->invitation_id);
        $this->assertSame($visitor->id, $view->visitor_id);
        $this->assertNotNull($view->viewed_at);
        $this->assertNull($view->metadata);

        $cookie = $response->getCookie(config('analytics.cookie_name'));
        $this->assertNotNull($cookie);
        $this->assertNotSame($cookie->getValue(), $visitor->visitor_token);
        $this->assertSame(hash('sha256', $cookie->getValue()), $visitor->visitor_token);
    }

    public function test_repeated_visits_with_same_cookie_are_one_unique_visitor(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();
        $invitation = $this->makePublishedInvitation($customer);

        $first = $this->get(route('public.invitation.show', $invitation->slug));
        $first->assertOk();

        $plainToken = $first->getCookie(config('analytics.cookie_name'))?->getValue();
        $this->assertNotNull($plainToken);

        $this->withCookie(config('analytics.cookie_name'), $plainToken)
            ->get(route('public.invitation.show', $invitation->slug))
            ->assertOk();

        $this->assertDatabaseCount('invitation_visitors', 1);
        $this->assertDatabaseCount('invitation_views', 2);

        $visitor = InvitationVisitor::query()->firstOrFail();
        $this->assertSame(2, $visitor->visit_count);
        $this->assertSame(hash('sha256', $plainToken), $visitor->visitor_token);
    }

    public function test_preview_and_draft_are_not_tracked_as_public_views(): void
    {
        $this->seed(PackageSeeder::class);
        $customer = User::factory()->create();
        $template = Template::factory()->create([
            'status' => 'active',
            'minimum_package_id' => null,
            'view_path' => 'templates.elegant-01.index',
        ]);

        $draft = Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'slug' => 'draft-undangan',
            'status' => InvitationStatus::Draft,
        ]);

        $this->get('/draft-undangan')->assertNotFound();
        $this->actingAs($customer)
            ->get(route('customer.invitations.preview', $draft))
            ->assertOk();

        $this->assertDatabaseCount('invitation_visitors', 0);
        $this->assertDatabaseCount('invitation_views', 0);
    }

    public function test_prune_command_removes_analytics_past_retention(): void
    {
        config(['analytics.retention_days' => 30]);

        $customer = User::factory()->create();
        $invitation = $this->makePublishedInvitation($customer);

        $oldVisitor = InvitationVisitor::create([
            'invitation_id' => $invitation->id,
            'visitor_token' => hash('sha256', 'old-visitor'),
            'first_seen_at' => now()->subDays(45),
            'last_seen_at' => now()->subDays(45),
            'visit_count' => 1,
        ]);
        InvitationView::create([
            'invitation_id' => $invitation->id,
            'visitor_id' => $oldVisitor->id,
            'viewed_at' => now()->subDays(45),
        ]);

        $recentVisitor = InvitationVisitor::create([
            'invitation_id' => $invitation->id,
            'visitor_token' => hash('sha256', 'recent-visitor'),
            'first_seen_at' => now()->subDays(3),
            'last_seen_at' => now()->subDays(3),
            'visit_count' => 1,
        ]);
        InvitationView::create([
            'invitation_id' => $invitation->id,
            'visitor_id' => $recentVisitor->id,
            'viewed_at' => now()->subDays(3),
        ]);

        $this->artisan('analytics:prune')
            ->expectsOutputToContain('retensi 30 hari')
            ->assertSuccessful();

        $this->assertDatabaseMissing('invitation_views', ['visitor_id' => $oldVisitor->id]);
        $this->assertDatabaseMissing('invitation_visitors', ['id' => $oldVisitor->id]);
        $this->assertDatabaseHas('invitation_views', ['visitor_id' => $recentVisitor->id]);
        $this->assertDatabaseHas('invitation_visitors', ['id' => $recentVisitor->id]);
    }
}

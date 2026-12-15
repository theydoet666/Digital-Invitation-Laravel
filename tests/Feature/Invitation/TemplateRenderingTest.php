<?php

namespace Tests\Feature\Invitation;

use App\Enums\CommentStatus;
use App\Models\Invitation;
use App\Models\InvitationAccount;
use App\Models\InvitationComment;
use App\Models\InvitationCouple;
use App\Models\InvitationEvent;
use App\Models\InvitationSetting;
use App\Models\InvitationStory;
use App\Models\Template;
use App\Models\User;
use App\Services\TemplateResolver;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class TemplateRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_three_templates_render_invitation_data_with_xss_escaping_and_moderation(): void
    {
        $this->seed(PackageSeeder::class);

        $customer = User::factory()->create();
        $viewPaths = [
            'templates.elegant-01.index' => 'template-elegant-01',
            'templates.minimalist-01.index' => 'template-minimalist-01',
            'templates.luxury-01.index' => 'template-luxury-01',
        ];

        foreach ($viewPaths as $viewPath => $cssClass) {
            $template = Template::factory()->create([
                'view_path' => $viewPath,
                'minimum_package_id' => null,
            ]);

            $invitation = Invitation::factory()->create([
                'user_id' => $customer->id,
                'template_id' => $template->id,
                'title' => 'Andi & Sari',
            ]);

            InvitationCouple::create([
                'invitation_id' => $invitation->id,
                'groom_name' => 'Andi <script>alert(1)</script>',
                'bride_name' => 'Sari Lestari',
            ]);

            InvitationEvent::create([
                'invitation_id' => $invitation->id,
                'event_name' => 'Akad Nikah',
                'event_date' => '2027-07-20',
                'start_time' => '09:00',
                'timezone' => 'Asia/Jakarta',
                'venue_name' => 'Gedung Serbaguna',
                'address' => 'Jl. Melati No. 10',
            ]);

            InvitationStory::create([
                'invitation_id' => $invitation->id,
                'title' => 'Kisah Awal',
                'story_date' => '2023',
                'description' => 'Awal bertemu.',
            ]);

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
                'message' => 'Komentar belum disetujui',
                'status' => CommentStatus::Pending,
            ]);

            InvitationSetting::create([
                'invitation_id' => $invitation->id,
                'show_countdown' => true,
                'show_story' => true,
                'show_gallery' => true,
                'show_rsvp' => true,
                'show_comments' => true,
                'show_gift' => true,
                'show_guest_name' => true,
            ]);

            // Pada paket Free, digital_gift = false sehingga rekening tidak ditampilkan meski show_gift = true
            InvitationAccount::create([
                'invitation_id' => $invitation->id,
                'bank_name' => 'BCA RAHASIA',
                'account_number' => '999888777',
                'account_holder' => 'Andi',
            ]);

            $response = $this->actingAs($customer)
                ->get(route('customer.invitations.preview', $invitation));

            $response->assertOk();
            $response->assertSee($cssClass);
            $response->assertSee('Akad Nikah');
            $response->assertSee('Kisah Awal');
            $response->assertSee('Selamat menempuh hidup baru!');
            $response->assertDontSee('Komentar belum disetujui');
            $response->assertDontSee('<script>alert(1)</script>', false);
            $response->assertDontSee('BCA RAHASIA');
        }
    }

    public function test_template_resolver_rejects_non_whitelisted_view_path(): void
    {
        $resolver = app(TemplateResolver::class);
        $template = new Template(['view_path' => 'layouts.admin']);

        $this->expectException(InvalidArgumentException::class);
        $resolver->resolve($template);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\Package;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_business_tables_exist(): void
    {
        $tables = [
            'users',
            'settings',
            'template_categories',
            'packages',
            'package_features',
            'templates',
            'invitations',
            'invitation_couples',
            'invitation_events',
            'invitation_stories',
            'invitation_galleries',
            'invitation_settings',
            'invitation_music',
            'invitation_accounts',
            'invitation_guests',
            'invitation_rsvps',
            'invitation_comments',
            'orders',
            'payment_providers',
            'payments',
            'payment_webhook_events',
            'subscriptions',
            'coupons',
            'coupon_usages',
            'subscription_logs',
            'invitation_visitors',
            'invitation_views',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Table {$table} does not exist.");
        }
    }

    public function test_core_eloquent_relationships_are_valid(): void
    {
        $user = User::factory()->create();
        $package = Package::factory()->create(['price' => 99000]);
        $template = Template::factory()->create(['minimum_package_id' => $package->id]);
        $invitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
        ]);
        $guest = InvitationGuest::factory()->create([
            'invitation_id' => $invitation->id,
        ]);

        $this->assertTrue($invitation->user->is($user));
        $this->assertTrue($invitation->template->is($template));
        $this->assertTrue($invitation->guests->contains($guest));
        $this->assertTrue($template->minimumPackage->is($package));
    }
}

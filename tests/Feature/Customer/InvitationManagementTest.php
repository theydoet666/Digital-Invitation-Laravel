<?php

namespace Tests\Feature\Customer;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_view_edit_preview_and_delete_own_draft_invitation(): void
    {
        $this->seed(PackageSeeder::class);

        $customer = User::factory()->create();
        $template = Template::factory()->create(['status' => 'active', 'minimum_package_id' => null]);

        $this->actingAs($customer)
            ->post(route('customer.invitations.store'), [
                'title' => 'Andi & Sari',
                'slug' => 'andi-sari',
                'template_id' => $template->id,
                'user_id' => 9999, // Tidak boleh dipercaya
            ])
            ->assertRedirect();

        $invitation = Invitation::where('slug', 'andi-sari')->firstOrFail();
        $this->assertSame($customer->id, $invitation->user_id);
        $this->assertSame(InvitationStatus::Draft, $invitation->status);

        $this->actingAs($customer)
            ->get(route('customer.invitations.show', $invitation))
            ->assertOk()
            ->assertSee('Andi &amp; Sari', false);

        $this->actingAs($customer)
            ->get(route('customer.invitations.preview', $invitation))
            ->assertOk()
            ->assertSee('Andi &amp; Sari', false);

        $this->actingAs($customer)
            ->put(route('customer.invitations.update', $invitation), [
                'title' => 'Andi & Sari Updated',
                'slug' => 'andi-sari-updated',
                'template_id' => $template->id,
            ])
            ->assertRedirect(route('customer.invitations.show', $invitation));

        $this->assertSame('andi-sari-updated', $invitation->fresh()->slug);

        $this->actingAs($customer)
            ->delete(route('customer.invitations.destroy', $invitation))
            ->assertRedirect(route('customer.invitations.index'));

        $this->assertSoftDeleted('invitations', ['id' => $invitation->id]);
    }

    public function test_multi_tenant_isolation_between_two_customers(): void
    {
        $this->seed(PackageSeeder::class);

        $customerA = User::factory()->create();
        $customerB = User::factory()->create();
        $template = Template::factory()->create(['status' => 'active', 'minimum_package_id' => null]);

        $invitationB = Invitation::factory()->create([
            'user_id' => $customerB->id,
            'template_id' => $template->id,
            'title' => 'Undangan Rahasia B',
            'slug' => 'rahasia-b',
        ]);

        // Customer A tidak melihat undangan Customer B di dashboard & daftar
        $this->actingAs($customerA)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertDontSee('Undangan Rahasia B');

        $this->actingAs($customerA)
            ->get(route('customer.invitations.index'))
            ->assertOk()
            ->assertDontSee('Undangan Rahasia B');

        // Customer A dilarang mengakses/mengubah/menghapus/preview undangan Customer B
        $this->actingAs($customerA)->get(route('customer.invitations.show', $invitationB))->assertForbidden();
        $this->actingAs($customerA)->get(route('customer.invitations.edit', $invitationB))->assertForbidden();
        $this->actingAs($customerA)->get(route('customer.invitations.preview', $invitationB))->assertForbidden();
        $this->actingAs($customerA)->put(route('customer.invitations.update', $invitationB), [
            'title' => 'Hack',
            'slug' => 'hack-b',
            'template_id' => $template->id,
        ])->assertForbidden();
        $this->actingAs($customerA)->delete(route('customer.invitations.destroy', $invitationB))->assertForbidden();
    }

    public function test_reserved_slug_duplicate_slug_and_inactive_template_are_rejected(): void
    {
        $this->seed(PackageSeeder::class);

        $customer = User::factory()->create();
        $activeTemplate = Template::factory()->create(['status' => 'active', 'minimum_package_id' => null]);
        $inactiveTemplate = Template::factory()->create(['status' => 'inactive', 'minimum_package_id' => null]);

        Invitation::factory()->create(['slug' => 'sudah-dipakai', 'template_id' => $activeTemplate->id]);

        // Reserved slug
        $this->actingAs($customer)->post(route('customer.invitations.store'), [
            'title' => 'Test Reserved',
            'slug' => 'admin',
            'template_id' => $activeTemplate->id,
        ])->assertSessionHasErrors('slug');

        // Duplicate slug
        $this->actingAs($customer)->post(route('customer.invitations.store'), [
            'title' => 'Test Duplicate',
            'slug' => 'sudah-dipakai',
            'template_id' => $activeTemplate->id,
        ])->assertSessionHasErrors('slug');

        // Inactive template
        $this->actingAs($customer)->post(route('customer.invitations.store'), [
            'title' => 'Test Inactive Template',
            'slug' => 'valid-slug-1',
            'template_id' => $inactiveTemplate->id,
        ])->assertSessionHasErrors('template_id');
    }

    public function test_package_max_invitations_limit_and_published_delete_block(): void
    {
        $this->seed(PackageSeeder::class); // Free package has max_invitations = 1

        $customer = User::factory()->create();
        $template = Template::factory()->create(['status' => 'active', 'minimum_package_id' => null]);

        $first = Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'status' => InvitationStatus::Published,
        ]);

        // Melebihi batas max_invitations = 1
        $this->actingAs($customer)->post(route('customer.invitations.store'), [
            'title' => 'Undangan Kedua',
            'slug' => 'undangan-kedua',
            'template_id' => $template->id,
        ])->assertSessionHasErrors('title');

        // Undangan berstatus published tidak dapat dihapus
        $this->actingAs($customer)
            ->delete(route('customer.invitations.destroy', $first))
            ->assertForbidden();
    }
}

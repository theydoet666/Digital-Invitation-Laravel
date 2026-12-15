<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_search_and_view_customer_without_password_leak(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create([
            'name' => 'Andi Wijaya',
            'email' => 'andi@example.com',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['q' => 'Andi']))
            ->assertOk()
            ->assertSee('Andi Wijaya')
            ->assertDontSee($customer->password);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $customer))
            ->assertOk()
            ->assertSee('Andi Wijaya')
            ->assertDontSee($customer->password);
    }

    public function test_customer_cannot_access_user_management(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_admin_cannot_escalate_role_to_super_admin_or_modify_super_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $customer = User::factory()->create();

        // Admin mencoba menaikkan dirinya menjadi super_admin
        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => UserRole::SuperAdmin->value,
                'status' => UserStatus::Active->value,
            ])
            ->assertForbidden();

        $this->assertSame(UserRole::Admin, $admin->fresh()->role);

        // Admin mencoba menaikkan customer menjadi super_admin
        $this->actingAs($admin)
            ->put(route('admin.users.update', $customer), [
                'name' => $customer->name,
                'email' => $customer->email,
                'role' => UserRole::SuperAdmin->value,
                'status' => UserStatus::Active->value,
            ])
            ->assertForbidden();

        // Admin mencoba mengubah super_admin
        $this->actingAs($admin)
            ->get(route('admin.users.edit', $superAdmin))
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-status', $superAdmin))
            ->assertForbidden();
    }

    public function test_deactivating_customer_preserves_order_history(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $package = Package::factory()->create(['price' => 99000]);
        $template = Template::factory()->create();
        $invitation = Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
        ]);

        $order = Order::create([
            'order_number' => 'ORD-PRESERVE-01',
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
            'subtotal' => 99000,
            'discount_amount' => 0,
            'total_amount' => 99000,
            'package_snapshot' => ['name' => $package->name],
            'status' => OrderStatus::Paid,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-status', $customer))
            ->assertRedirect();

        $this->assertSame(UserStatus::Inactive, $customer->fresh()->status);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'order_number' => 'ORD-PRESERVE-01']);
    }
}

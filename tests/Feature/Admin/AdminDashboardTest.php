<?php

namespace Tests\Feature\Admin;

use App\Enums\InvitationStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_displays_aggregated_metrics_from_database(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $package = Package::factory()->create(['price' => 150000]);
        $template = Template::factory()->create();

        $invitation = Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'status' => InvitationStatus::Published,
        ]);

        Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'status' => InvitationStatus::Draft,
        ]);

        $order = Order::create([
            'order_number' => 'ORD-2026-0001',
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
            'subtotal' => 150000,
            'discount_amount' => 0,
            'total_amount' => 150000,
            'package_snapshot' => ['name' => $package->name, 'price' => 150000],
            'status' => OrderStatus::Paid,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'manual_transfer',
            'amount' => 150000,
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);

        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'manual_transfer',
            'amount' => 99000,
            'status' => PaymentStatus::Submitted,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Rp 150.000');
        $response->assertDontSee('Rp 249.000');
        $response->assertSee('Draft: 1');
        $response->assertSee('Published: 1');
        $response->assertSee('ORD-2026-0001');
    }

    public function test_customer_cannot_access_admin_dashboard(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }
}

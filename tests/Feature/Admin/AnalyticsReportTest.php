<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Template;
use App\Models\User;
use App\Services\AnalyticsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnalyticsReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    private function createOrder(
        User $customer,
        Invitation $invitation,
        Package $package,
        string $orderNumber,
        float $amount,
        OrderStatus $status,
        string $createdAt
    ): Order {
        $order = Order::create([
            'order_number' => $orderNumber,
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
            'subtotal' => $amount,
            'discount_amount' => 0,
            'total_amount' => $amount,
            'package_snapshot' => ['name' => $package->name, 'price' => $amount],
            'status' => $status,
        ]);

        DB::table('orders')->where('id', $order->id)->update([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        return $order;
    }

    public function test_admin_analytics_aggregates_metrics_and_filters_by_date_and_status(): void
    {
        $customer = User::factory()->create();
        DB::table('users')->where('id', $customer->id)->update(['created_at' => '2026-03-05 09:00:00']);

        $template = Template::factory()->create();
        $package = Package::factory()->create(['price' => 150000]);

        $invitation = Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
        ]);
        DB::table('invitations')->where('id', $invitation->id)->update(['created_at' => '2026-03-05 10:00:00']);

        $paidOrder = $this->createOrder(
            $customer,
            $invitation,
            $package,
            'ORD-MAR-PAID',
            150000,
            OrderStatus::Paid,
            '2026-03-10 10:00:00'
        );

        Payment::create([
            'order_id' => $paidOrder->id,
            'payment_method' => 'manual_transfer',
            'amount' => 150000,
            'status' => PaymentStatus::Paid,
            'paid_at' => Carbon::parse('2026-03-11 11:00:00'),
        ]);

        $pendingOrder = $this->createOrder(
            $customer,
            $invitation,
            $package,
            'ORD-MAR-PENDING',
            75000,
            OrderStatus::AwaitingPayment,
            '2026-03-12 10:00:00'
        );

        Payment::create([
            'order_id' => $pendingOrder->id,
            'payment_method' => 'manual_transfer',
            'amount' => 75000,
            'status' => PaymentStatus::Submitted,
            'paid_at' => null,
        ]);

        $this->createOrder(
            $customer,
            $invitation,
            $package,
            'ORD-MAR-CANCELLED',
            50000,
            OrderStatus::Cancelled,
            '2026-03-15 10:00:00'
        );

        $oldOrder = $this->createOrder(
            $customer,
            $invitation,
            $package,
            'ORD-DEC-OLD',
            500000,
            OrderStatus::Paid,
            '2025-12-10 10:00:00'
        );

        Payment::create([
            'order_id' => $oldOrder->id,
            'payment_method' => 'manual_transfer',
            'amount' => 500000,
            'status' => PaymentStatus::Paid,
            'paid_at' => Carbon::parse('2025-12-11 11:00:00'),
        ]);

        $aprilOrder = $this->createOrder(
            $customer,
            $invitation,
            $package,
            'ORD-APR-PAID',
            120000,
            OrderStatus::Paid,
            '2026-04-02 10:00:00'
        );

        Payment::create([
            'order_id' => $aprilOrder->id,
            'payment_method' => 'manual_transfer',
            'amount' => 120000,
            'status' => PaymentStatus::Paid,
            'paid_at' => Carbon::parse('2026-04-02 12:00:00'),
        ]);

        $analytics = app(AnalyticsService::class);
        $data = $analytics->getAdminReportData(
            Carbon::parse('2026-03-01'),
            Carbon::parse('2026-03-31')
        );

        $this->assertSame(1, $data['kpis']['new_users']);
        $this->assertSame(1, $data['kpis']['new_invitations']);
        $this->assertSame(3, $data['kpis']['orders_total']);
        $this->assertSame(275000.0, $data['kpis']['orders_total_amount']);
        $this->assertSame(150000.0, $data['kpis']['verified_revenue']);
        $this->assertSame(1, $data['kpis']['pending_payments_count']);
        $this->assertSame(75000.0, $data['kpis']['pending_payments_amount']);
        $this->assertSame(3, array_sum($data['charts']['orders']));
        $this->assertSame(150000.0, array_sum($data['charts']['revenue']));
        $this->assertSame(3, $data['orders']->total());
        $this->assertSame(
            ['ORD-MAR-CANCELLED', 'ORD-MAR-PENDING', 'ORD-MAR-PAID'],
            $data['orders']->getCollection()->pluck('order_number')->all()
        );

        $paidOnly = $analytics->getAdminReportData(
            Carbon::parse('2026-03-01'),
            Carbon::parse('2026-03-31'),
            OrderStatus::Paid
        );
        $this->assertSame(1, $paidOnly['kpis']['orders_total']);
        $this->assertSame(150000.0, $paidOnly['kpis']['orders_total_amount']);
        $this->assertSame(['ORD-MAR-PAID'], $paidOnly['orders']->getCollection()->pluck('order_number')->all());
        $this->assertSame(1, array_sum($paidOnly['charts']['orders']));

        $response = $this->actingAs($this->admin)->get(route('admin.analytics.index', [
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-31',
            'order_status' => OrderStatus::Paid->value,
        ]));

        $response->assertOk();
        $response->assertSee('Rp 150.000');
        $response->assertSee('ORD-MAR-PAID');
        $response->assertDontSee('ORD-DEC-OLD');
        $response->assertDontSee('ORD-APR-PAID');
        $response->assertSee('Tren Pendapatan Bulanan');
    }

    public function test_admin_analytics_order_report_is_paginated(): void
    {
        $customer = User::factory()->create();
        $template = Template::factory()->create();
        $package = Package::factory()->create(['price' => 50000]);
        $invitation = Invitation::factory()->create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
        ]);

        for ($i = 1; $i <= 17; $i++) {
            $this->createOrder(
                $customer,
                $invitation,
                $package,
                sprintf('ORD-PAGE-%02d', $i),
                50000,
                OrderStatus::Paid,
                sprintf('2026-03-%02d 10:00:00', $i)
            );
        }

        $paginator = app(AnalyticsService::class)->getAdminReportData(
            Carbon::parse('2026-03-01'),
            Carbon::parse('2026-03-31'),
            null,
            5
        )['orders'];

        $this->assertSame(17, $paginator->total());
        $this->assertSame(5, $paginator->count());
        $this->assertSame(4, $paginator->lastPage());

        $response = $this->actingAs($this->admin)->get(route('admin.analytics.index', [
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-31',
            'orders_page' => 2,
        ]));

        $response->assertOk();
        $response->assertSee('ORD-PAGE-02');
        $response->assertSee('ORD-PAGE-01');
        $response->assertDontSee('ORD-PAGE-07');
        $response->assertSee('orders_page=1', false);
    }

    public function test_admin_analytics_validates_date_range(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.analytics.index', [
                'start_date' => '2026-03-31',
                'end_date' => '2026-03-01',
            ]))
            ->assertSessionHasErrors('end_date');

        $this->actingAs($this->admin)
            ->get(route('admin.analytics.index', [
                'start_date' => '2025-01-01',
                'end_date' => '2026-03-01',
            ]))
            ->assertSessionHasErrors('end_date');
    }

    public function test_customer_cannot_access_admin_analytics(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.analytics.index'))
            ->assertForbidden();
    }
}

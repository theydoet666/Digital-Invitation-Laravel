<?php

namespace Tests\Feature\Subscription;

use App\Enums\InvitationStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionLog;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SubscriptionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        config([
            'payment.order_expiry_hours' => 24,
            'payment.subscription_start_basis' => 'payment',
        ]);
    }

    public function test_database_constraint_allows_only_one_active_subscription_per_invitation_but_keeps_history(): void
    {
        $customer = User::factory()->create();
        $invitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $package = Package::factory()->create(['price' => 150000, 'status' => 'active']);

        Subscription::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
            'package_name_snapshot' => 'Paket Aktif',
            'start_at' => now()->subDay(),
            'end_at' => now()->addDays(30),
            'status' => SubscriptionStatus::Active,
            'price_snapshot' => 150000,
            'features_snapshot' => ['max_guests' => 50],
            'auto_renew' => false,
        ]);

        try {
            Subscription::create([
                'user_id' => $customer->id,
                'invitation_id' => $invitation->id,
                'package_id' => $package->id,
                'package_name_snapshot' => 'Paket Aktif Kedua',
                'start_at' => now(),
                'end_at' => now()->addDays(60),
                'status' => SubscriptionStatus::Active,
                'price_snapshot' => 150000,
                'features_snapshot' => ['max_guests' => 50],
                'auto_renew' => false,
            ]);
            $this->fail('Database harus menolak dua subscription active untuk undangan yang sama.');
        } catch (UniqueConstraintViolationException) {
            // expected
        }

        Subscription::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
            'package_name_snapshot' => 'Paket Kedaluwarsa',
            'start_at' => now()->subDays(60),
            'end_at' => now()->subDay(),
            'status' => SubscriptionStatus::Expired,
            'price_snapshot' => 99000,
            'features_snapshot' => ['max_guests' => 25],
            'auto_renew' => false,
        ]);

        Subscription::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
            'package_name_snapshot' => 'Paket Dibatalkan',
            'start_at' => now()->subDays(30),
            'end_at' => now()->addDays(30),
            'status' => SubscriptionStatus::Cancelled,
            'price_snapshot' => 75000,
            'features_snapshot' => ['max_guests' => 10],
            'auto_renew' => false,
        ]);

        $this->assertDatabaseCount('subscriptions', 3);
        $this->assertSame(
            1,
            Subscription::query()
                ->where('invitation_id', $invitation->id)
                ->where('status', SubscriptionStatus::Active->value)
                ->count()
        );
    }

    public function test_activation_uses_configurable_start_basis_and_preserves_package_snapshot(): void
    {
        config(['payment.subscription_start_basis' => 'publish']);

        $customer = User::factory()->create();
        $publishedAt = now()->subDays(10)->startOfSecond();
        $invitation = Invitation::factory()->create([
            'user_id' => $customer->id,
            'published_at' => $publishedAt,
        ]);
        $package = Package::factory()->create([
            'name' => 'Premium Snapshot',
            'price' => 199000,
            'duration_days' => 30,
            'status' => 'active',
        ]);

        $order = app(OrderService::class)->createOrder($customer, [
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
        ]);

        $subscription = app(SubscriptionService::class)->activateForOrder($order, $customer);

        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertTrue($subscription->start_at->equalTo($publishedAt));
        $this->assertTrue($subscription->end_at->equalTo($publishedAt->copy()->addDays(30)));
        $this->assertSame('Premium Snapshot', $subscription->package_name_snapshot);
        $this->assertSame('199000.00', $subscription->price_snapshot);
        $this->assertIsArray($subscription->features_snapshot);
        $this->assertArrayHasKey('max_guests', $subscription->features_snapshot);

        $log = SubscriptionLog::query()->where('subscription_id', $subscription->id)->firstOrFail();
        $this->assertSame('activated', $log->action);
        $this->assertNull($log->old_status);
        $this->assertSame(SubscriptionStatus::Active->value, $log->new_status);
        $this->assertStringContainsString($order->order_number, (string) $log->notes);

        $package->update([
            'name' => 'Nama Paket Baru',
            'price' => 999000,
            'duration_days' => 365,
        ]);

        $subscription->refresh();

        $this->assertSame('Premium Snapshot', $subscription->package_name_snapshot);
        $this->assertSame('Premium Snapshot', $subscription->displayPackageName());
        $this->assertSame('199000.00', $subscription->price_snapshot);
        $this->assertTrue($subscription->end_at->equalTo($publishedAt->copy()->addDays(30)));
    }

    public function test_paid_order_renews_active_subscription_extends_published_expiry_and_logs_audit(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $invitation = Invitation::factory()->create([
            'user_id' => $customer->id,
            'status' => InvitationStatus::Published,
            'published_at' => now()->subDays(5),
            'expired_at' => now()->addDays(30),
        ]);

        $basic = Package::factory()->create([
            'name' => 'Basic Lama',
            'price' => 100000,
            'duration_days' => 30,
            'status' => 'active',
        ]);
        $premium = Package::factory()->create([
            'name' => 'Premium Baru',
            'price' => 200000,
            'duration_days' => 60,
            'status' => 'active',
        ]);

        $firstOrder = app(OrderService::class)->createOrder($customer, [
            'invitation_id' => $invitation->id,
            'package_id' => $basic->id,
        ]);
        $firstPayment = $this->submitAndApprove($firstOrder, $customer, $admin);

        $subscription = Subscription::query()->where('invitation_id', $invitation->id)->firstOrFail();
        $oldEndAt = now()->addDays(10)->startOfSecond();
        $subscription->update(['end_at' => $oldEndAt]);
        $invitation->update(['expired_at' => $oldEndAt]);

        // Order baru saat subscription masih aktif harus diperbolehkan sebagai perpanjangan.
        $renewalOrder = app(OrderService::class)->createOrder($customer, [
            'invitation_id' => $invitation->id,
            'package_id' => $premium->id,
        ]);
        $renewalPayment = $this->submitAndApprove($renewalOrder, $customer, $admin);

        $subscription->refresh();
        $invitation->refresh();
        $renewalOrder->refresh();
        $renewalPayment->refresh();

        $expectedNewEndAt = $oldEndAt->copy()->addDays(60);

        $this->assertSame(OrderStatus::Paid, $renewalOrder->status);
        $this->assertSame(PaymentStatus::Paid, $renewalPayment->status);
        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertSame($subscription->id, Subscription::query()->firstOrFail()->id);
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertTrue($subscription->end_at->equalTo($expectedNewEndAt));
        $this->assertSame($premium->id, $subscription->package_id);
        $this->assertSame('Premium Baru', $subscription->package_name_snapshot);
        $this->assertSame('200000.00', $subscription->price_snapshot);
        $this->assertTrue($invitation->expired_at->equalTo($expectedNewEndAt));

        // Snapshot order lama tetap historis.
        $this->assertSame('Basic Lama', $firstOrder->fresh()->package_snapshot['name']);

        $logs = SubscriptionLog::query()
            ->where('subscription_id', $subscription->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $logs);
        $this->assertSame('activated', $logs[0]->action);
        $this->assertSame('renewed', $logs[1]->action);
        $this->assertSame(SubscriptionStatus::Active->value, $logs[1]->old_status);
        $this->assertSame(SubscriptionStatus::Active->value, $logs[1]->new_status);
        $this->assertSame($admin->id, $logs[1]->user_id);
        $this->assertStringContainsString($renewalOrder->order_number, (string) $logs[1]->notes);
        $this->assertStringContainsString('Basic Lama', (string) $logs[1]->notes);
        $this->assertStringContainsString('Premium Baru', (string) $logs[1]->notes);
        $this->assertSame('Basic Lama', $firstOrder->fresh()->package_snapshot['name']);
        $this->assertSame($firstPayment->id, Payment::query()->findOrFail($firstPayment->id)->id);

        // Approve ulang payment yang sama tidak boleh menambah masa aktif lagi.
        try {
            app(PaymentService::class)->approve($renewalPayment, $admin);
            $this->fail('Approve ulang pembayaran yang sudah paid harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment', $exception->errors());
        }

        $this->assertTrue($subscription->fresh()->end_at->equalTo($expectedNewEndAt));
        $this->assertSame(2, SubscriptionLog::query()->where('subscription_id', $subscription->id)->count());
    }

    public function test_lifetime_active_subscription_blocks_new_order(): void
    {
        $customer = User::factory()->create();
        $invitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $package = Package::factory()->create(['price' => 150000, 'duration_days' => 90, 'status' => 'active']);

        Subscription::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
            'package_name_snapshot' => 'Lifetime',
            'start_at' => now(),
            'end_at' => null,
            'status' => SubscriptionStatus::Active,
            'price_snapshot' => 150000,
            'features_snapshot' => ['max_guests' => 100],
            'auto_renew' => false,
        ]);

        try {
            app(OrderService::class)->createOrder($customer, [
                'invitation_id' => $invitation->id,
                'package_id' => $package->id,
            ]);
            $this->fail('Undangan dengan paket tanpa batas waktu tidak boleh membuat order perpanjangan.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('invitation_id', $exception->errors());
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_scheduler_expires_overdue_subscriptions_and_logs_once(): void
    {
        $customer = User::factory()->create();
        $package = Package::factory()->create(['price' => 150000, 'duration_days' => 30, 'status' => 'active']);

        $overdueInvitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $futureInvitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $unlimitedInvitation = Invitation::factory()->create(['user_id' => $customer->id]);

        $overdue = $this->makeSubscription($customer, $overdueInvitation, $package, [
            'start_at' => now()->subDays(40),
            'end_at' => now()->subMinute(),
            'status' => SubscriptionStatus::Active,
            'package_name_snapshot' => 'Overdue',
        ]);

        $future = $this->makeSubscription($customer, $futureInvitation, $package, [
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
            'status' => SubscriptionStatus::Active,
            'package_name_snapshot' => 'Future',
        ]);

        $unlimited = $this->makeSubscription($customer, $unlimitedInvitation, $package, [
            'start_at' => now()->subMonth(),
            'end_at' => null,
            'status' => SubscriptionStatus::Active,
            'package_name_snapshot' => 'Unlimited',
        ]);

        $this->artisan('subscriptions:expire')
            ->expectsOutput('Subscription kedaluwarsa diproses: 1')
            ->assertSuccessful();

        $this->assertSame(SubscriptionStatus::Expired, $overdue->fresh()->status);
        $this->assertSame(SubscriptionStatus::Active, $future->fresh()->status);
        $this->assertSame(SubscriptionStatus::Active, $unlimited->fresh()->status);

        $log = SubscriptionLog::query()->where('subscription_id', $overdue->id)->firstOrFail();
        $this->assertSame('expired', $log->action);
        $this->assertSame(SubscriptionStatus::Active->value, $log->old_status);
        $this->assertSame(SubscriptionStatus::Expired->value, $log->new_status);
        $this->assertNull($log->user_id);
        $this->assertDatabaseCount('subscription_logs', 1);

        $this->artisan('subscriptions:expire')
            ->expectsOutput('Subscription kedaluwarsa diproses: 0')
            ->assertSuccessful();

        $this->assertDatabaseCount('subscription_logs', 1);

        $scheduled = collect(app(Schedule::class)->events())->contains(
            fn ($event): bool => str_contains((string) $event->command, 'subscriptions:expire')
        );
        $this->assertTrue($scheduled, 'Command subscriptions:expire harus terdaftar di scheduler.');
    }

    public function test_expired_subscription_can_be_renewed_as_new_active_record_and_history_remains(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $invitation = Invitation::factory()->create([
            'user_id' => $customer->id,
            'status' => InvitationStatus::Published,
            'published_at' => now()->subDays(60),
            'expired_at' => now()->subDay(),
        ]);
        $package = Package::factory()->create([
            'name' => 'Paket Perpanjangan Setelah Expired',
            'price' => 150000,
            'duration_days' => 30,
            'status' => 'active',
        ]);

        $oldSubscription = $this->makeSubscription($customer, $invitation, $package, [
            'start_at' => now()->subDays(60),
            'end_at' => now()->subDay(),
            'status' => SubscriptionStatus::Active,
            'package_name_snapshot' => 'Paket Lama Sudah Expired',
        ]);

        $order = app(OrderService::class)->createOrder($customer, [
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
        ]);

        $this->assertSame(SubscriptionStatus::Expired, $oldSubscription->fresh()->status);
        $this->assertDatabaseCount('subscriptions', 1);

        $this->submitAndApprove($order, $customer, $admin);

        $subscriptions = Subscription::query()
            ->where('invitation_id', $invitation->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $subscriptions);
        $this->assertSame($oldSubscription->id, $subscriptions[0]->id);
        $this->assertSame(SubscriptionStatus::Expired, $subscriptions[0]->status);
        $this->assertSame('Paket Lama Sudah Expired', $subscriptions[0]->package_name_snapshot);

        $newSubscription = $subscriptions[1];
        $this->assertNotSame($oldSubscription->id, $newSubscription->id);
        $this->assertSame(SubscriptionStatus::Active, $newSubscription->status);
        $this->assertSame('Paket Perpanjangan Setelah Expired', $newSubscription->package_name_snapshot);
        $this->assertTrue(
            $newSubscription->end_at->greaterThan(now()->addDays(29)),
            'Subscription baru harus memiliki masa aktif 30 hari dari waktu aktivasi.'
        );

        $oldActions = SubscriptionLog::query()
            ->where('subscription_id', $oldSubscription->id)
            ->orderBy('id')
            ->pluck('action')
            ->all();
        $this->assertSame(['expired'], $oldActions);

        $newLog = SubscriptionLog::query()
            ->where('subscription_id', $newSubscription->id)
            ->firstOrFail();
        $this->assertSame('activated', $newLog->action);
        $this->assertStringContainsString($order->order_number, (string) $newLog->notes);

        $invitation->refresh();
        $this->assertTrue($invitation->expired_at->isFuture());
        $this->assertTrue(
            $invitation->expired_at->greaterThan(now()->addDays(29)),
            'Undangan published harus mengikuti expiry subscription baru.'
        );
    }

    public function test_admin_can_cancel_subscription_and_audit_log_is_recorded(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $invitation = Invitation::factory()->create([
            'user_id' => $customer->id,
            'status' => InvitationStatus::Published,
            'published_at' => now()->subDay(),
            'expired_at' => now()->addDays(30),
        ]);
        $package = Package::factory()->create([
            'name' => 'Basic Cancel Test',
            'price' => 150000,
            'duration_days' => 90,
            'status' => 'active',
        ]);
        $subscription = $this->makeSubscription($customer, $invitation, $package, [
            'start_at' => now()->subDay(),
            'end_at' => now()->addDays(30),
            'status' => SubscriptionStatus::Active,
            'package_name_snapshot' => 'Basic Cancel Test',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.subscriptions.index'))
            ->assertOk()
            ->assertSee('Basic Cancel Test')
            ->assertSee($invitation->title);

        $this->actingAs($admin)
            ->get(route('admin.subscriptions.show', $subscription))
            ->assertOk()
            ->assertSee('Batalkan Subscription');

        $this->actingAs($admin)
            ->post(route('admin.subscriptions.cancel', $subscription), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.subscriptions.cancel', $subscription), [
                'reason' => 'Permintaan pembatalan pelanggan.',
            ])
            ->assertRedirect(route('admin.subscriptions.show', $subscription))
            ->assertSessionHasNoErrors();

        $subscription->refresh();
        $invitation->refresh();

        $this->assertSame(SubscriptionStatus::Cancelled, $subscription->status);
        $this->assertNotNull($invitation->expired_at);
        $this->assertTrue($invitation->expired_at->lte(now()));

        $log = SubscriptionLog::query()->where('subscription_id', $subscription->id)->firstOrFail();
        $this->assertSame('cancelled', $log->action);
        $this->assertSame(SubscriptionStatus::Active->value, $log->old_status);
        $this->assertSame(SubscriptionStatus::Cancelled->value, $log->new_status);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('Permintaan pembatalan pelanggan.', $log->notes);

        $this->actingAs($admin)
            ->post(route('admin.subscriptions.cancel', $subscription), [
                'reason' => 'Percobaan pembatalan kedua.',
            ])
            ->assertSessionHasErrors('subscription');

        $this->assertSame(1, SubscriptionLog::query()->where('subscription_id', $subscription->id)->count());
    }

    public function test_subscription_pages_enforce_role_and_tenant_isolation_and_show_history(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $invitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $otherInvitation = Invitation::factory()->create(['user_id' => $otherCustomer->id]);

        $ownPackage = Package::factory()->create(['name' => 'Paket Milik Sendiri', 'price' => 120000, 'status' => 'active']);
        $otherPackage = Package::factory()->create(['name' => 'Paket Rahasia Lain', 'price' => 180000, 'status' => 'active']);

        $ownActive = $this->makeSubscription($customer, $invitation, $ownPackage, [
            'start_at' => now()->subDay(),
            'end_at' => now()->addDays(30),
            'status' => SubscriptionStatus::Active,
            'package_name_snapshot' => 'Paket Milik Sendiri',
        ]);
        $ownExpired = $this->makeSubscription($customer, $invitation, $ownPackage, [
            'start_at' => now()->subDays(90),
            'end_at' => now()->subDay(),
            'status' => SubscriptionStatus::Expired,
            'package_name_snapshot' => 'Paket Kedaluwarsa Sendiri',
            'price_snapshot' => 99000,
        ]);
        $otherActive = $this->makeSubscription($otherCustomer, $otherInvitation, $otherPackage, [
            'start_at' => now()->subDay(),
            'end_at' => now()->addDays(60),
            'status' => SubscriptionStatus::Active,
            'package_name_snapshot' => 'Paket Rahasia Lain',
        ]);

        SubscriptionLog::create([
            'subscription_id' => $ownActive->id,
            'user_id' => $customer->id,
            'action' => 'activated',
            'old_status' => null,
            'new_status' => SubscriptionStatus::Active->value,
            'notes' => 'Aktivasi awal pengujian.',
        ]);

        // Customer melihat riwayat sendiri saja.
        $this->actingAs($customer)
            ->get(route('customer.subscriptions.index'))
            ->assertOk()
            ->assertSee('Paket Milik Sendiri')
            ->assertSee('Paket Kedaluwarsa Sendiri')
            ->assertDontSee('Paket Rahasia Lain');

        $this->actingAs($customer)
            ->get(route('customer.subscriptions.index', ['status' => 'expired']))
            ->assertOk()
            ->assertSee('Paket Kedaluwarsa Sendiri')
            ->assertDontSee('Paket Milik Sendiri');

        $this->actingAs($customer)
            ->get(route('customer.subscriptions.show', $ownActive))
            ->assertOk()
            ->assertSee('Aktivasi awal pengujian.')
            ->assertSee('Paket Milik Sendiri');

        $this->actingAs($customer)
            ->get(route('customer.subscriptions.show', $ownExpired))
            ->assertOk();

        $this->actingAs($customer)
            ->get(route('customer.subscriptions.show', $otherActive))
            ->assertForbidden();

        // Halaman undangan pemilik menampilkan histori paket.
        $this->actingAs($customer)
            ->get(route('customer.invitations.show', $invitation))
            ->assertOk()
            ->assertSee('Riwayat Paket &amp; Langganan', false)
            ->assertSee('Paket Milik Sendiri')
            ->assertSee('Paket Kedaluwarsa Sendiri');

        // Customer lain tidak dapat melihat riwayat customer pertama.
        $this->actingAs($otherCustomer)
            ->get(route('customer.subscriptions.index'))
            ->assertOk()
            ->assertSee('Paket Rahasia Lain')
            ->assertDontSee('Paket Milik Sendiri');

        // Customer tidak boleh mengakses area admin.
        $this->actingAs($customer)->get(route('admin.subscriptions.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.subscriptions.show', $ownActive))->assertForbidden();
        $this->actingAs($customer)
            ->post(route('admin.subscriptions.cancel', $ownActive), ['reason' => 'Tidak berwenang.'])
            ->assertForbidden();

        // Admin dapat melihat seluruh subscription lintas tenant dan filter.
        $this->actingAs($admin)
            ->get(route('admin.subscriptions.index'))
            ->assertOk()
            ->assertSee('Paket Milik Sendiri')
            ->assertSee('Paket Rahasia Lain');

        $this->actingAs($admin)
            ->get(route('admin.subscriptions.index', ['q' => $otherCustomer->email]))
            ->assertOk()
            ->assertSee('Paket Rahasia Lain')
            ->assertDontSee('Paket Milik Sendiri');

        $this->actingAs($admin)
            ->get(route('admin.subscriptions.index', ['status' => 'expired']))
            ->assertOk()
            ->assertSee('Paket Kedaluwarsa Sendiri')
            ->assertDontSee('Paket Rahasia Lain');

        $this->actingAs($admin)
            ->get(route('admin.subscriptions.show', $ownActive))
            ->assertOk()
            ->assertSee('Aktivasi awal pengujian.');
    }

    private function submitAndApprove(Order $order, User $customer, User $admin): Payment
    {
        $paymentService = app(PaymentService::class);

        $payment = $paymentService->submitManualTransfer(
            $order,
            UploadedFile::fake()->image('bukti-transfer.jpg', 600, 400),
            $customer
        );

        return $paymentService->approve($payment, $admin);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeSubscription(
        User $user,
        Invitation $invitation,
        Package $package,
        array $attributes = []
    ): Subscription {
        return Subscription::create(array_merge([
            'user_id' => $user->id,
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
            'package_name_snapshot' => $package->name,
            'start_at' => now(),
            'end_at' => now()->addDays(30),
            'status' => SubscriptionStatus::Active,
            'price_snapshot' => $package->price,
            'features_snapshot' => ['max_guests' => 50, 'max_gallery' => 10],
            'auto_renew' => false,
        ], $attributes));
    }
}

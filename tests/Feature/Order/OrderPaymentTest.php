<?php

namespace Tests\Feature\Order;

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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        config([
            'payment.order_expiry_hours' => 24,
            'payment.subscription_start_basis' => 'payment',
            'payment.manual_transfer' => [
                'bank_name' => 'Bank Mandiri',
                'account_number' => '1234567890',
                'account_holder' => 'PT Undangan Digital',
                'notes' => 'Gunakan berita transfer nomor order.',
            ],
        ]);
    }

    public function test_customer_can_create_order_with_package_snapshot_and_correct_totals(): void
    {
        $customer = User::factory()->create();
        $invitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $package = Package::factory()->create([
            'name' => 'Premium Test',
            'price' => 199000,
            'duration_days' => 365,
            'status' => 'active',
        ]);

        $response = $this->actingAs($customer)->post(route('customer.orders.store'), [
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
            // Input berbahaya dari frontend harus diabaikan.
            'user_id' => $customer->id + 1000,
            'subtotal' => 1,
            'discount_amount' => 0,
            'total_amount' => 1,
            'status' => 'paid',
        ]);

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('customer.orders.show', $order));
        $response->assertSessionHasNoErrors();

        $this->assertStringStartsWith('ORD-', $order->order_number);
        $this->assertSame($customer->id, $order->user_id);
        $this->assertSame($invitation->id, $order->invitation_id);
        $this->assertSame($package->id, $order->package_id);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('199000.00', $order->subtotal);
        $this->assertSame('0.00', $order->discount_amount);
        $this->assertSame('199000.00', $order->total_amount);
        $this->assertNotNull($order->expires_at);
        $this->assertTrue($order->expires_at->isFuture());

        $this->assertSame('Premium Test', $order->package_snapshot['name']);
        $this->assertEquals(199000, $order->package_snapshot['price']);
        $this->assertSame(365, $order->package_snapshot['duration_days']);
        $this->assertArrayHasKey('features', $order->package_snapshot);
        $this->assertArrayHasKey('max_guests', $order->package_snapshot['features']);

        // Perubahan paket setelah order tidak boleh mengubah histori order.
        $package->update(['name' => 'Harga Baru', 'price' => 999000, 'duration_days' => 30]);

        $order->refresh();
        $this->assertSame('Premium Test', $order->package_snapshot['name']);
        $this->assertEquals(199000, $order->package_snapshot['price']);
        $this->assertSame(365, $order->package_snapshot['duration_days']);
        $this->assertSame('199000.00', $order->total_amount);
    }

    public function test_customer_cannot_order_for_unowned_invitation_or_ineligible_package(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $otherInvitation = Invitation::factory()->create(['user_id' => $otherCustomer->id]);
        $ownInvitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $activePaidPackage = Package::factory()->create(['price' => 99000, 'status' => 'active']);
        $inactivePackage = Package::factory()->create(['price' => 99000, 'status' => 'inactive']);
        $freePackage = Package::factory()->create(['price' => 0, 'status' => 'active']);

        $this->actingAs($customer)->post(route('customer.orders.store'), [
            'invitation_id' => $otherInvitation->id,
            'package_id' => $activePaidPackage->id,
        ])->assertSessionHasErrors('invitation_id');

        $this->actingAs($customer)->post(route('customer.orders.store'), [
            'invitation_id' => $ownInvitation->id,
            'package_id' => $inactivePackage->id,
        ])->assertSessionHasErrors('package_id');

        $this->actingAs($customer)->post(route('customer.orders.store'), [
            'invitation_id' => $ownInvitation->id,
            'package_id' => $freePackage->id,
        ])->assertSessionHasErrors('package_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_duplicate_open_order_is_prevented_and_cancelled_order_allows_new_order(): void
    {
        $customer = User::factory()->create();
        $invitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $package = Package::factory()->create(['price' => 150000, 'status' => 'active']);

        $this->actingAs($customer)->post(route('customer.orders.store'), [
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
        ])->assertSessionHasNoErrors();

        $firstOrder = Order::query()->firstOrFail();

        $this->actingAs($customer)->post(route('customer.orders.store'), [
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
        ])->assertSessionHasErrors('invitation_id');

        $this->assertDatabaseCount('orders', 1);

        $this->actingAs($customer)->post(route('customer.orders.cancel', $firstOrder))
            ->assertRedirect(route('customer.orders.show', $firstOrder))
            ->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Cancelled, $firstOrder->fresh()->status);

        $this->actingAs($customer)->post(route('customer.orders.store'), [
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('orders', 2);
    }

    public function test_customer_uploads_proof_to_private_storage_and_access_is_restricted(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $invitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $package = Package::factory()->create(['price' => 150000, 'status' => 'active']);
        $order = $this->createOrder($customer, $invitation, $package);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Bank Mandiri')
            ->assertSee('1234567890')
            ->assertSee('Rp 150.000');

        $this->actingAs($customer)->post(route('customer.orders.payments.store', $order), [
            'proof' => UploadedFile::fake()->image('bukti-transfer.jpg', 600, 400),
        ])->assertRedirect(route('customer.orders.show', $order))
            ->assertSessionHasNoErrors();

        $payment = $order->payments()->firstOrFail();
        $order->refresh();

        $this->assertSame(PaymentStatus::Submitted, $payment->status);
        $this->assertSame('manual_transfer', $payment->payment_method);
        $this->assertSame('150000.00', $payment->amount);
        $this->assertNull($payment->paid_at);
        $this->assertNull($payment->verified_by);
        $this->assertNull($payment->verified_at);
        $this->assertNotNull($payment->proof_path);
        $this->assertStringStartsWith('payment-proofs/'.$order->id.'/', $payment->proof_path);
        $this->assertStringNotContainsString('bukti-transfer', $payment->proof_path);

        Storage::disk('local')->assertExists($payment->proof_path);
        Storage::disk('public')->assertMissing($payment->proof_path);

        // Customer pemilik dapat mengunduh bukti miliknya.
        $ownerProof = $this->actingAs($customer)
            ->get(route('customer.orders.payments.proof', [$order, $payment]));
        $ownerProof->assertOk();
        $this->assertNotEmpty($ownerProof->streamedContent());

        // Admin dapat mengakses halaman pembayaran dan mengunduh bukti.
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk();
        $this->actingAs($admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee($order->order_number);
        $this->actingAs($admin)->get(route('admin.payments.show', $payment))->assertOk();
        $this->actingAs($admin)
            ->get(route('admin.payments.proof', $payment))
            ->assertOk();

        // Customer lain tidak dapat melihat order, daftar, maupun bukti.
        $this->actingAs($otherCustomer)
            ->get(route('customer.orders.index'))
            ->assertOk()
            ->assertDontSee($order->order_number);
        $this->actingAs($otherCustomer)
            ->get(route('customer.orders.show', $order))
            ->assertForbidden();
        $this->actingAs($otherCustomer)
            ->get(route('customer.orders.payments.proof', [$order, $payment]))
            ->assertForbidden();
        $this->actingAs($otherCustomer)
            ->post(route('customer.orders.payments.store', $order), [
                'proof' => UploadedFile::fake()->image('bukti.jpg'),
            ])->assertForbidden();

        // Customer tidak boleh mengakses area admin.
        $this->actingAs($customer)->get(route('admin.payments.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.payments.show', $payment))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.payments.approve', $payment))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.orders.index'))->assertForbidden();
    }

    public function test_payment_proof_validation_and_duplicate_payment_prevention(): void
    {
        $customer = User::factory()->create();
        $invitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $package = Package::factory()->create(['price' => 150000, 'status' => 'active']);
        $order = $this->createOrder($customer, $invitation, $package);

        $this->actingAs($customer)
            ->post(route('customer.orders.payments.store', $order), [])
            ->assertSessionHasErrors('proof');

        $this->actingAs($customer)
            ->post(route('customer.orders.payments.store', $order), [
                'proof' => UploadedFile::fake()->create('bukti.txt', 10, 'text/plain'),
            ])->assertSessionHasErrors('proof');

        $this->actingAs($customer)
            ->post(route('customer.orders.payments.store', $order), [
                'proof' => UploadedFile::fake()->image('terlalu-besar.jpg')->size(6000),
            ])->assertSessionHasErrors('proof');

        $this->assertDatabaseCount('payments', 0);

        $this->actingAs($customer)->post(route('customer.orders.payments.store', $order), [
            'proof' => UploadedFile::fake()->image('bukti-pertama.jpg'),
        ])->assertSessionHasNoErrors();

        $firstPayment = $order->payments()->firstOrFail();
        $this->assertDatabaseCount('payments', 1);

        // Unggah bukti kedua saat bukti pertama masih menunggu verifikasi harus ditolak.
        $this->actingAs($customer)->post(route('customer.orders.payments.store', $order), [
            'proof' => UploadedFile::fake()->image('bukti-kedua.jpg'),
        ])->assertSessionHasErrors('proof');

        $this->assertDatabaseCount('payments', 1);
        $this->assertSame($firstPayment->id, $order->payments()->firstOrFail()->id);
        Storage::disk('local')->assertExists($firstPayment->proof_path);
        $this->assertCount(1, Storage::disk('local')->files('payment-proofs/'.$order->id));

        // Order dengan pembayaran menunggu verifikasi tidak dapat dibatalkan customer.
        $this->actingAs($customer)
            ->post(route('customer.orders.cancel', $order))
            ->assertSessionHasErrors('order');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_admin_approval_marks_paid_and_activates_subscription_with_audit_trail(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $invitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $package = Package::factory()->create([
            'name' => 'Basic Test',
            'price' => 150000,
            'duration_days' => 90,
            'status' => 'active',
        ]);
        $order = $this->createOrder($customer, $invitation, $package);
        $payment = $this->uploadProof($customer, $order);

        $this->actingAs($admin)
            ->post(route('admin.payments.approve', $payment))
            ->assertRedirect(route('admin.payments.show', $payment))
            ->assertSessionHasNoErrors();

        $payment->refresh();
        $order->refresh();

        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame($admin->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
        $this->assertNull($payment->rejection_reason);
        $this->assertSame(OrderStatus::Paid, $order->status);

        $subscription = Subscription::query()->where('invitation_id', $invitation->id)->firstOrFail();
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame($customer->id, $subscription->user_id);
        $this->assertSame($package->id, $subscription->package_id);
        $this->assertSame('150000.00', $subscription->price_snapshot);
        $this->assertIsArray($subscription->features_snapshot);
        $this->assertArrayHasKey('max_guests', $subscription->features_snapshot);
        $this->assertNotNull($subscription->start_at);
        $this->assertNotNull($subscription->end_at);
        $this->assertTrue(
            $subscription->start_at->copy()->addDays(90)->equalTo($subscription->end_at),
            'Masa aktif subscription harus mengikuti duration_days snapshot paket.'
        );
        $this->assertFalse($subscription->auto_renew);

        $log = SubscriptionLog::query()->where('subscription_id', $subscription->id)->firstOrFail();
        $this->assertSame('activated', $log->action);
        $this->assertNull($log->old_status);
        $this->assertSame(SubscriptionStatus::Active->value, $log->new_status);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertStringContainsString($order->order_number, (string) $log->notes);

        // Customer melihat status subscription aktif pada halaman order.
        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('Basic Test')
            ->assertSee('diverifikasi');

        // Approve ulang tidak boleh membuat subscription kedua.
        $this->actingAs($admin)
            ->post(route('admin.payments.approve', $payment))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertSame(1, Payment::query()->where('status', PaymentStatus::Paid->value)->count());
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(1, SubscriptionLog::query()->where('subscription_id', $subscription->id)->count());
    }

    public function test_approval_renews_existing_active_subscription_without_duplicate_active_record(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $invitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $package = Package::factory()->create([
            'name' => 'Basic Renewal Test',
            'price' => 150000,
            'duration_days' => 90,
            'status' => 'active',
        ]);
        $order = $this->createOrder($customer, $invitation, $package);
        $payment = $this->uploadProof($customer, $order);

        $existingStart = now()->subDay()->startOfSecond();
        $existingEnd = now()->addDays(30)->startOfSecond();

        $existingSubscription = Subscription::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
            'package_name_snapshot' => 'Paket Lama',
            'start_at' => $existingStart,
            'end_at' => $existingEnd,
            'status' => SubscriptionStatus::Active,
            'price_snapshot' => 50000,
            'features_snapshot' => ['max_guests' => 100],
            'auto_renew' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payments.approve', $payment))
            ->assertSessionHasNoErrors();

        $payment->refresh();
        $order->refresh();
        $existingSubscription->refresh();

        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertSame($existingSubscription->id, Subscription::query()->firstOrFail()->id);
        $this->assertSame(SubscriptionStatus::Active, $existingSubscription->status);
        $this->assertTrue($existingSubscription->start_at->equalTo($existingStart));
        $this->assertTrue($existingSubscription->end_at->equalTo($existingEnd->copy()->addDays(90)));
        $this->assertSame('Basic Renewal Test', $existingSubscription->package_name_snapshot);
        $this->assertSame('150000.00', $existingSubscription->price_snapshot);
        $this->assertArrayHasKey('max_guests', $existingSubscription->features_snapshot);

        $log = SubscriptionLog::query()
            ->where('subscription_id', $existingSubscription->id)
            ->firstOrFail();
        $this->assertSame('renewed', $log->action);
        $this->assertSame(SubscriptionStatus::Active->value, $log->old_status);
        $this->assertSame(SubscriptionStatus::Active->value, $log->new_status);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertStringContainsString($order->order_number, (string) $log->notes);
    }

    public function test_admin_rejects_payment_with_reason_and_customer_can_resubmit(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $invitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $package = Package::factory()->create(['price' => 150000, 'duration_days' => 90, 'status' => 'active']);
        $order = $this->createOrder($customer, $invitation, $package);
        $firstPayment = $this->uploadProof($customer, $order);

        $this->actingAs($admin)
            ->post(route('admin.payments.reject', $firstPayment), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame(PaymentStatus::Submitted, $firstPayment->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.payments.reject', $firstPayment), [
                'rejection_reason' => 'Nominal transfer tidak sesuai dengan total order.',
            ])->assertRedirect(route('admin.payments.show', $firstPayment))
            ->assertSessionHasNoErrors();

        $firstPayment->refresh();

        $this->assertSame(PaymentStatus::Rejected, $firstPayment->status);
        $this->assertSame('Nominal transfer tidak sesuai dengan total order.', $firstPayment->rejection_reason);
        $this->assertSame($admin->id, $firstPayment->verified_by);
        $this->assertNotNull($firstPayment->verified_at);
        $this->assertNull($firstPayment->paid_at);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertDatabaseCount('subscriptions', 0);
        $this->assertDatabaseCount('subscription_logs', 0);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('Nominal transfer tidak sesuai dengan total order.');

        // Payment yang sudah ditolak tidak dapat disetujui.
        $this->actingAs($admin)
            ->post(route('admin.payments.approve', $firstPayment))
            ->assertSessionHasErrors('payment');

        $this->assertSame(PaymentStatus::Rejected, $firstPayment->fresh()->status);
        $this->assertDatabaseCount('subscriptions', 0);

        // Customer dapat mengunggah ulang bukti pembayaran yang benar.
        $this->actingAs($customer)->post(route('customer.orders.payments.store', $order), [
            'proof' => UploadedFile::fake()->image('bukti-perbaikan.png'),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('payments', 2);

        $secondPayment = $order->payments()->latest('id')->firstOrFail();
        $this->assertSame(PaymentStatus::Submitted, $secondPayment->status);
        $this->assertSame('Nominal transfer tidak sesuai dengan total order.', $firstPayment->fresh()->rejection_reason);

        $this->actingAs($admin)
            ->post(route('admin.payments.approve', $secondPayment))
            ->assertSessionHasNoErrors();

        $this->assertSame(PaymentStatus::Paid, $secondPayment->fresh()->status);
        $this->assertSame(PaymentStatus::Rejected, $firstPayment->fresh()->status);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertSame(SubscriptionStatus::Active, Subscription::query()->firstOrFail()->status);
    }

    public function test_expired_order_cannot_receive_payment_and_can_be_replaced_with_new_order(): void
    {
        $customer = User::factory()->create();
        $invitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $package = Package::factory()->create(['price' => 150000, 'duration_days' => 90, 'status' => 'active']);
        $order = $this->createOrder($customer, $invitation, $package);

        $order->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk();

        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);

        $this->actingAs($customer)->post(route('customer.orders.payments.store', $order), [
            'proof' => UploadedFile::fake()->image('terlambat.jpg'),
        ])->assertSessionHasErrors('proof');

        $this->assertDatabaseCount('payments', 0);

        $this->actingAs($customer)->post(route('customer.orders.store'), [
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('orders', 2);
        $this->assertSame(1, Order::query()->where('status', OrderStatus::Pending->value)->count());
        $this->assertSame(1, Order::query()->where('status', OrderStatus::Expired->value)->count());
    }

    public function test_package_snapshot_used_for_subscription_even_if_package_changes_after_payment(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $invitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $package = Package::factory()->create([
            'name' => 'Basic Lama',
            'price' => 99000,
            'duration_days' => 90,
            'status' => 'active',
        ]);
        $order = $this->createOrder($customer, $invitation, $package);
        $payment = $this->uploadProof($customer, $order);

        $package->update(['name' => 'Basic Baru', 'price' => 250000, 'duration_days' => 365]);

        $this->actingAs($admin)
            ->post(route('admin.payments.approve', $payment))
            ->assertSessionHasNoErrors();

        $subscription = Subscription::query()->where('invitation_id', $invitation->id)->firstOrFail();

        $this->assertSame('99000.00', $subscription->price_snapshot);
        $this->assertTrue($subscription->start_at->copy()->addDays(90)->equalTo($subscription->end_at));
        $this->assertSame('99000.00', $order->fresh()->total_amount);
        $this->assertSame('Basic Lama', $order->fresh()->package_snapshot['name']);
    }

    private function createOrder(User $customer, Invitation $invitation, Package $package): Order
    {
        return app(OrderService::class)->createOrder($customer, [
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
        ]);
    }

    private function uploadProof(User $customer, Order $order, string $filename = 'bukti-transfer.jpg'): Payment
    {
        $this->actingAs($customer)->post(route('customer.orders.payments.store', $order), [
            'proof' => UploadedFile::fake()->image($filename, 400, 300),
        ])->assertSessionHasNoErrors();

        return $order->payments()->latest('id')->firstOrFail();
    }
}

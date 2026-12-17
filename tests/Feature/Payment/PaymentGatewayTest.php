<?php

namespace Tests\Feature\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\GatewayTransactionStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Exceptions\PaymentGatewayNotConfiguredException;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Models\PaymentWebhookEvent;
use App\Models\Subscription;
use App\Models\SubscriptionLog;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentGateway\MockPaymentGateway;
use App\Services\PaymentGateway\NullPaymentGateway;
use App\Services\PaymentGateway\PaymentGatewayStatusMapper;
use App\Services\PaymentGateway\WebhookSignatureVerifier;
use App\Services\PaymentGatewayManager;
use App\Services\PaymentService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payment.gateway.default' => 'null',
            'payment.gateway.mock.base_url' => 'https://mock-gateway.test',
            'payment.gateway.mock.webhook_secret' => null,
        ]);
    }

    public function test_default_manager_uses_null_gateway_and_fails_explicitly_when_not_configured(): void
    {
        $manager = app(PaymentGatewayManager::class);
        $gateway = $manager->driver();

        $this->assertInstanceOf(NullPaymentGateway::class, $gateway);
        $this->assertInstanceOf(PaymentGatewayInterface::class, $gateway);
        $this->assertFalse($gateway->supportsCancel());

        try {
            $gateway->createTransaction(new Payment);
            $this->fail('NullPaymentGateway seharusnya melempar exception.');
        } catch (PaymentGatewayNotConfiguredException $exception) {
            $this->assertStringContainsString('belum dikonfigurasi', $exception->getMessage());
        }

        $this->expectException(PaymentGatewayNotConfiguredException::class);
        $manager->driver('provider-tidak-ada');
    }

    public function test_mock_gateway_driver_is_blocked_outside_testing_environment(): void
    {
        $manager = app(PaymentGatewayManager::class);
        $manager->forget('mock');

        $originalEnv = app()['env'] ?? 'testing';
        app()['env'] = 'production';

        try {
            $manager->driver('mock');
            $this->fail('Driver mock seharusnya tidak dapat dipakai di production.');
        } catch (PaymentGatewayNotConfiguredException $exception) {
            $this->assertStringContainsString('testing', $exception->getMessage());
        } finally {
            app()['env'] = $originalEnv;
            $manager->forget('mock');
        }
    }

    public function test_provider_credentials_are_encrypted_at_rest_and_hidden_from_serialization(): void
    {
        $provider = $this->makeProvider(credentials: [
            'webhook_secret' => 'rahasia-webhook-123',
            'server_key' => 'rahasia-server-456',
        ]);

        $rawCredentials = (string) DB::table('payment_providers')
            ->where('id', $provider->id)
            ->value('credentials');

        $this->assertNotSame('', $rawCredentials);
        $this->assertStringNotContainsString('rahasia-webhook-123', $rawCredentials);
        $this->assertStringNotContainsString('rahasia-server-456', $rawCredentials);

        $fresh = PaymentProvider::query()->findOrFail($provider->id);
        $this->assertSame('rahasia-webhook-123', $fresh->credential('webhook_secret'));
        $this->assertSame('default', $fresh->credential('tidak_ada', 'default'));
        $this->assertArrayNotHasKey('credentials', $fresh->toArray());
        $this->assertStringNotContainsString('rahasia-webhook-123', json_encode($fresh));
    }

    public function test_customer_can_initiate_gateway_payment_without_activating_subscription_or_duplicating_payment(): void
    {
        [$customer, $order] = $this->createCustomerOrder();
        $provider = $this->makeProvider();

        $service = app(PaymentService::class);
        $payment = $service->initiateGatewayPayment($order, $provider, $customer);

        $this->assertSame($order->id, $payment->order_id);
        $this->assertSame('mock', $payment->payment_method);
        $this->assertSame($provider->id, $payment->payment_provider_id);
        $this->assertSame('150000.00', $payment->amount);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertStringStartsWith('MOCK-', (string) $payment->provider_reference);

        $url = $service->gatewayPaymentUrl($payment);
        $this->assertSame(
            'https://mock-gateway.test/pay/'.$payment->provider_reference,
            $url
        );

        // Membuat transaksi gateway tidak boleh mengaktifkan subscription.
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertDatabaseCount('subscriptions', 0);
        $this->assertDatabaseCount('subscription_logs', 0);

        try {
            $service->initiateGatewayPayment($order, $provider, $customer);
            $this->fail('Pembayaran ganda seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment', $exception->errors());
        }

        $this->assertDatabaseCount('payments', 1);
    }

    public function test_gateway_payment_initiation_enforces_ownership_active_provider_and_mock_contract(): void
    {
        [$customer, $order] = $this->createCustomerOrder();
        $otherCustomer = User::factory()->create();
        $service = app(PaymentService::class);

        $inactiveProvider = $this->makeProvider(active: false, code: 'mock-inactive');

        try {
            $service->initiateGatewayPayment($order, $inactiveProvider, $customer);
            $this->fail('Provider tidak aktif seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment_provider', $exception->errors());
        }

        $provider = $this->makeProvider();

        try {
            $service->initiateGatewayPayment($order, $provider, $otherCustomer);
            $this->fail('Customer lain seharusnya tidak boleh membayar order ini.');
        } catch (AuthorizationException) {
            // expected
        }

        $this->assertDatabaseCount('payments', 0);

        $payment = $service->initiateGatewayPayment($order, $provider, $customer);

        $manager = app(PaymentGatewayManager::class);
        $gateway = $manager->forProvider($provider);

        $this->assertInstanceOf(MockPaymentGateway::class, $gateway);
        $this->assertSame($service->gatewayPaymentUrl($payment), $gateway->paymentUrl($payment));
        $this->assertTrue($gateway->supportsCancel());
        $this->assertSame(GatewayTransactionStatus::Pending, $gateway->checkStatus($payment));

        $gateway->setTransactionStatus((string) $payment->provider_reference, GatewayTransactionStatus::Paid);
        $this->assertSame(GatewayTransactionStatus::Paid, $gateway->checkStatus($payment));

        $this->assertSame(GatewayTransactionStatus::Cancelled, $gateway->cancel($payment));
        $this->assertSame(GatewayTransactionStatus::Cancelled, $gateway->checkStatus($payment));
    }

    public function test_webhook_rejects_invalid_or_missing_signature_without_logging_event(): void
    {
        [$customer, $order] = $this->createCustomerOrder();
        $provider = $this->makeProvider();
        $payment = app(PaymentService::class)->initiateGatewayPayment($order, $provider, $customer);

        $payload = [
            'event_id' => 'evt-invalid-sig',
            'provider_reference' => $payment->provider_reference,
            'status' => 'paid',
        ];

        $this->postWebhookRaw($provider, $payload, 'signature-palsu')
            ->assertStatus(401)
            ->assertJson(['message' => 'Invalid webhook signature.']);

        $this->postWebhookRaw($provider, $payload, null, false)
            ->assertStatus(401);

        $this->assertDatabaseCount('payment_webhook_events', 0);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertDatabaseCount('subscriptions', 0);

        $this->postWebhookRaw('provider-tidak-ada', $payload, 'apa-saja')
            ->assertStatus(404);
    }

    public function test_valid_paid_webhook_logs_event_activates_subscription_once_and_is_idempotent(): void
    {
        [$customer, $order] = $this->createCustomerOrder();
        $provider = $this->makeProvider();
        $payment = app(PaymentService::class)->initiateGatewayPayment($order, $provider, $customer);

        // Redirect/return browser dengan query status tidak boleh mengaktifkan apa pun.
        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order).'?status=paid&payment_status=paid&provider_reference='.$payment->provider_reference)
            ->assertOk();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertDatabaseCount('subscriptions', 0);

        $payload = [
            'event_id' => 'evt-paid-1',
            'provider_reference' => $payment->provider_reference,
            'status' => 'settlement',
            'amount' => '150000.00',
        ];

        $this->postWebhookRaw($provider, $payload)
            ->assertOk()
            ->assertJson([
                'status' => 'processed',
                'event_id' => 'evt-paid-1',
            ]);

        $payment->refresh();
        $order->refresh();

        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertNotNull($payment->verified_at);
        $this->assertNull($payment->verified_by);
        $this->assertSame(OrderStatus::Paid, $order->status);

        $event = PaymentWebhookEvent::query()->where('event_id', 'evt-paid-1')->firstOrFail();
        $this->assertSame($provider->id, $event->payment_provider_id);
        $this->assertSame('mock', $event->provider);
        $this->assertSame(PaymentWebhookEvent::STATUS_PROCESSED, $event->processing_status);
        $this->assertNotNull($event->processed_at);
        $this->assertSame('evt-paid-1', $event->payload['event_id']);

        $subscription = Subscription::query()->where('invitation_id', $order->invitation_id)->firstOrFail();
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame($customer->id, $subscription->user_id);
        $this->assertSame('150000.00', $subscription->price_snapshot);
        $this->assertTrue($subscription->start_at->copy()->addDays(90)->equalTo($subscription->end_at));

        $log = SubscriptionLog::query()->where('subscription_id', $subscription->id)->firstOrFail();
        $this->assertSame('activated', $log->action);
        $this->assertSame(SubscriptionStatus::Active->value, $log->new_status);

        $paidAt = $payment->paid_at;

        // Replay event ID yang sama harus idempotent.
        $this->postWebhookRaw($provider, $payload)
            ->assertOk()
            ->assertJson(['status' => 'duplicate', 'event_id' => 'evt-paid-1']);

        $this->assertDatabaseCount('payment_webhook_events', 1);
        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertDatabaseCount('subscription_logs', 1);
        $this->assertTrue($paidAt->equalTo($payment->fresh()->paid_at));

        // Event baru dengan status paid untuk transaksi yang sudah paid tidak
        // boleh membuat subscription kedua.
        $this->postWebhookRaw($provider, [
            'event_id' => 'evt-paid-2',
            'provider_reference' => $payment->provider_reference,
            'status' => 'paid',
        ])->assertOk()->assertJson(['status' => 'processed', 'event_id' => 'evt-paid-2']);

        $this->assertDatabaseCount('payment_webhook_events', 2);
        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertDatabaseCount('subscription_logs', 1);
        $this->assertSame(1, Payment::query()->where('status', PaymentStatus::Paid->value)->count());
    }

    public function test_webhook_with_unknown_payment_or_unknown_status_is_ignored_and_still_logged(): void
    {
        [$customer, $order] = $this->createCustomerOrder();
        $provider = $this->makeProvider();
        $payment = app(PaymentService::class)->initiateGatewayPayment($order, $provider, $customer);

        $this->postWebhookRaw($provider, [
            'event_id' => 'evt-unknown-ref',
            'provider_reference' => 'MOCK-TIDAK-ADA',
            'status' => 'paid',
        ])->assertOk()->assertJson(['status' => 'ignored', 'event_id' => 'evt-unknown-ref']);

        $unknownRefEvent = PaymentWebhookEvent::query()->where('event_id', 'evt-unknown-ref')->firstOrFail();
        $this->assertSame(PaymentWebhookEvent::STATUS_IGNORED, $unknownRefEvent->processing_status);
        $this->assertNotNull($unknownRefEvent->processed_at);

        $this->postWebhookRaw($provider, [
            'event_id' => 'evt-unknown-status',
            'provider_reference' => $payment->provider_reference,
            'status' => 'status-tidak-dikenal',
        ])->assertOk()->assertJson(['status' => 'ignored', 'event_id' => 'evt-unknown-status']);

        $unknownStatusEvent = PaymentWebhookEvent::query()->where('event_id', 'evt-unknown-status')->firstOrFail();
        $this->assertSame(PaymentWebhookEvent::STATUS_IGNORED, $unknownStatusEvent->processing_status);
        $this->assertNotNull($unknownStatusEvent->processed_at);

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_webhook_failure_rolls_back_payment_and_logs_failed_event(): void
    {
        [$customer, $order] = $this->createCustomerOrder();
        $provider = $this->makeProvider();
        $payment = app(PaymentService::class)->initiateGatewayPayment($order, $provider, $customer);

        Subscription::create([
            'user_id' => $customer->id,
            'invitation_id' => $order->invitation_id,
            'package_id' => $order->package_id,
            'start_at' => now(),
            'end_at' => now()->addDays(30),
            'status' => SubscriptionStatus::Active,
            'price_snapshot' => 50000,
            'features_snapshot' => ['max_guests' => 100],
            'auto_renew' => false,
        ]);

        $this->postWebhookRaw($provider, [
            'event_id' => 'evt-conflict',
            'provider_reference' => $payment->provider_reference,
            'status' => 'paid',
        ])->assertStatus(500)->assertJson(['status' => 'failed', 'event_id' => 'evt-conflict']);

        $payment->refresh();
        $order->refresh();

        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertNull($payment->paid_at);
        $this->assertNull($payment->verified_at);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertDatabaseCount('subscription_logs', 0);

        $event = PaymentWebhookEvent::query()->where('event_id', 'evt-conflict')->firstOrFail();
        $this->assertSame(PaymentWebhookEvent::STATUS_FAILED, $event->processing_status);
        $this->assertNull($event->processed_at);
    }

    public function test_service_status_sync_and_cancel_use_gateway_driver_without_double_activation(): void
    {
        [$customer, $order] = $this->createCustomerOrder();
        $provider = $this->makeProvider();
        $service = app(PaymentService::class);
        $payment = $service->initiateGatewayPayment($order, $provider, $customer);

        $gateway = app(PaymentGatewayManager::class)->forProvider($provider);
        $gateway->setTransactionStatus((string) $payment->provider_reference, GatewayTransactionStatus::Paid);

        $synced = $service->syncGatewayPaymentStatus($payment);

        $this->assertSame(PaymentStatus::Paid, $synced->status);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertDatabaseCount('subscription_logs', 1);

        // Sinkronisasi ulang status paid tidak boleh mengaktifkan subscription lagi.
        $service->syncGatewayPaymentStatus($payment);
        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertDatabaseCount('subscription_logs', 1);

        // Customer kedua membuat order baru untuk menguji cancel transaksi pending.
        $customer2 = User::factory()->create();
        $invitation2 = Invitation::factory()->create(['user_id' => $customer2->id]);
        $package2 = Package::factory()->create(['price' => 99000, 'duration_days' => 30, 'status' => 'active']);
        $order2 = app(OrderService::class)->createOrder($customer2, [
            'invitation_id' => $invitation2->id,
            'package_id' => $package2->id,
        ]);
        $payment2 = $service->initiateGatewayPayment($order2, $provider, $customer2);

        $cancelled = $service->cancelGatewayPayment($payment2, $customer2);

        $this->assertSame(PaymentStatus::Failed, $cancelled->status);
        $this->assertSame(OrderStatus::Pending, $order2->fresh()->status);
        $this->assertSame(GatewayTransactionStatus::Cancelled, $gateway->checkStatus($payment2));
    }

    public function test_status_mapper_handles_provider_mapping_and_unknown_status_safely(): void
    {
        $mapper = app(PaymentGatewayStatusMapper::class);

        $this->assertSame(GatewayTransactionStatus::Paid, $mapper->mapRawStatus('PAID'));
        $this->assertSame(
            GatewayTransactionStatus::Paid,
            $mapper->mapRawStatus('settlement', ['settlement' => 'paid'])
        );
        $this->assertSame(
            GatewayTransactionStatus::Expired,
            $mapper->mapRawStatus('expire', ['expire' => GatewayTransactionStatus::Expired])
        );
        $this->assertSame(GatewayTransactionStatus::Unknown, $mapper->mapRawStatus('status-aneh'));
        $this->assertSame(GatewayTransactionStatus::Unknown, $mapper->mapRawStatus(''));

        $this->assertSame(PaymentStatus::Pending, $mapper->toPaymentStatus(GatewayTransactionStatus::Pending));
        $this->assertSame(PaymentStatus::Paid, $mapper->toPaymentStatus(GatewayTransactionStatus::Paid));
        $this->assertSame(PaymentStatus::Failed, $mapper->toPaymentStatus(GatewayTransactionStatus::Failed));
        $this->assertSame(PaymentStatus::Expired, $mapper->toPaymentStatus(GatewayTransactionStatus::Expired));
        $this->assertSame(PaymentStatus::Failed, $mapper->toPaymentStatus(GatewayTransactionStatus::Cancelled));
        $this->assertSame(PaymentStatus::Refunded, $mapper->toPaymentStatus(GatewayTransactionStatus::Refunded));
        $this->assertNull($mapper->toPaymentStatus(GatewayTransactionStatus::Unknown));

        $this->assertSame(OrderStatus::Paid, $mapper->toOrderStatus(PaymentStatus::Paid));
        $this->assertSame(OrderStatus::Refunded, $mapper->toOrderStatus(PaymentStatus::Refunded));
        $this->assertNull($mapper->toOrderStatus(PaymentStatus::Failed));

        $verifier = app(WebhookSignatureVerifier::class);
        $signature = $verifier->hmacSha256('{"contoh":true}', 'secret-uji');

        $this->assertTrue($verifier->verifyHmacSha256('{"contoh":true}', $signature, 'secret-uji'));
        $this->assertTrue($verifier->verifyHmacSha256('{"contoh":true}', strtoupper($signature), 'secret-uji'));
        $this->assertFalse($verifier->verifyHmacSha256('{"contoh":true}', 'salah', 'secret-uji'));
        $this->assertFalse($verifier->verifyHmacSha256('{"contoh":true}', $signature, ''));
    }

    /**
     * @return array{0: User, 1: Order}
     */
    private function createCustomerOrder(): array
    {
        $customer = User::factory()->create();
        $invitation = Invitation::factory()->create(['user_id' => $customer->id]);
        $package = Package::factory()->create([
            'name' => 'Basic Gateway Test',
            'price' => 150000,
            'duration_days' => 90,
            'status' => 'active',
        ]);

        $order = app(OrderService::class)->createOrder($customer, [
            'invitation_id' => $invitation->id,
            'package_id' => $package->id,
        ]);

        return [$customer, $order];
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    private function makeProvider(
        bool $active = true,
        string $code = 'mock',
        array $credentials = []
    ): PaymentProvider {
        return PaymentProvider::create([
            'name' => 'Mock Payment Gateway',
            'code' => $code,
            'credentials' => array_merge([
                'webhook_secret' => 'mock-webhook-secret-uji',
            ], $credentials),
            'is_sandbox' => true,
            'is_active' => $active,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function postWebhookRaw(
        PaymentProvider|string $provider,
        array $payload,
        ?string $signature = null,
        bool $includeSignature = true
    ): TestResponse {
        $providerCode = $provider instanceof PaymentProvider ? $provider->code : $provider;
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        $secret = $provider instanceof PaymentProvider
            ? (string) $provider->credential('webhook_secret')
            : 'mock-webhook-secret-uji';

        $signature ??= hash_hmac('sha256', $body, $secret);
        $serverHeaders = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ];

        if ($includeSignature) {
            $serverHeaders['HTTP_X_MOCK_SIGNATURE'] = $signature;
        }

        return $this->call(
            'POST',
            route('payments.webhook', ['provider' => $providerCode]),
            [],
            [],
            [],
            $serverHeaders,
            $body
        );
    }
}

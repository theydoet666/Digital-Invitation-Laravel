<?php

namespace App\Services;

use App\Exceptions\InvalidGatewayPayloadException;
use App\Exceptions\PaymentGatewayNotConfiguredException;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Models\PaymentWebhookEvent;
use App\Services\PaymentGateway\PaymentGatewayStatusMapper;
use App\Services\PaymentGateway\PaymentWebhookResult;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentWebhookService
{
    public function __construct(
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly PaymentService $paymentService,
        private readonly PaymentGatewayStatusMapper $statusMapper
    ) {}

    public function handle(string $providerCode, Request $request): PaymentWebhookResult
    {
        $providerCode = strtolower(trim($providerCode));

        if ($providerCode === '') {
            throw new PaymentGatewayNotConfiguredException('Payment provider tidak dikenal.');
        }

        $provider = PaymentProvider::query()
            ->where('code', $providerCode)
            ->first();

        if (! $provider instanceof PaymentProvider) {
            throw new PaymentGatewayNotConfiguredException('Payment provider tidak dikenal.');
        }

        // Verifikasi signature adalah tanggung jawab driver. Event tidak dicatat
        // sebelum signature dan payload dinyatakan valid.
        $webhook = $this->gatewayManager->forProvider($provider)->verifyWebhook($request);

        $eventId = trim($webhook->eventId);
        $providerReference = trim($webhook->providerReference);

        if ($eventId === '' || $providerReference === '') {
            throw new InvalidGatewayPayloadException('Event ID dan referensi transaksi wajib tersedia.');
        }

        try {
            $event = PaymentWebhookEvent::create([
                'payment_provider_id' => $provider->id,
                'provider' => $provider->code,
                'event_id' => $eventId,
                'payload' => $webhook->payload,
                'processing_status' => PaymentWebhookEvent::STATUS_PENDING,
                'processed_at' => null,
            ]);
        } catch (UniqueConstraintViolationException) {
            $existing = PaymentWebhookEvent::query()
                ->where('provider', $provider->code)
                ->where('event_id', $eventId)
                ->first();

            if ($existing instanceof PaymentWebhookEvent) {
                Log::info('payment.webhook.duplicate', [
                    'provider' => $provider->code,
                    'event_id' => $eventId,
                    'processing_status' => $existing->processing_status,
                ]);

                return new PaymentWebhookResult(PaymentWebhookResult::STATUS_DUPLICATE, null, $existing);
            }

            throw new PaymentGatewayNotConfiguredException('Gagal mencatat event webhook.');
        }

        Log::info('payment.webhook.received', [
            'provider' => $provider->code,
            'event_id' => $eventId,
            'gateway_status' => $webhook->status->value,
        ]);

        if ($this->statusMapper->toPaymentStatus($webhook->status) === null) {
            $event->markIgnored();

            Log::info('payment.webhook.ignored', [
                'provider' => $provider->code,
                'event_id' => $eventId,
                'reason' => 'unknown_status',
            ]);

            return new PaymentWebhookResult(PaymentWebhookResult::STATUS_IGNORED, null, $event->fresh());
        }

        try {
            $payment = DB::transaction(function () use ($provider, $providerReference, $webhook, $eventId) {
                $payment = Payment::query()
                    ->where('payment_provider_id', $provider->id)
                    ->where('provider_reference', $providerReference)
                    ->lockForUpdate()
                    ->first();

                if (! $payment instanceof Payment) {
                    return null;
                }

                return $this->paymentService->applyGatewayStatus($payment, $webhook->status, [
                    'provider' => $provider->code,
                    'event_id' => $eventId,
                    'source' => 'webhook',
                ]);
            });

            if (! $payment instanceof Payment) {
                $event->markIgnored();

                Log::warning('payment.webhook.payment_not_found', [
                    'provider' => $provider->code,
                    'event_id' => $eventId,
                ]);

                return new PaymentWebhookResult(PaymentWebhookResult::STATUS_IGNORED, null, $event->fresh());
            }

            $event->markProcessed();

            Log::info('payment.webhook.processed', [
                'provider' => $provider->code,
                'event_id' => $eventId,
                'payment_id' => $payment->id,
                'payment_status' => $payment->status->value,
            ]);

            return new PaymentWebhookResult(PaymentWebhookResult::STATUS_PROCESSED, $payment, $event->fresh());
        } catch (Throwable $exception) {
            $event->markFailed();

            Log::error('payment.webhook.failed', [
                'provider' => $provider->code,
                'event_id' => $eventId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return new PaymentWebhookResult(PaymentWebhookResult::STATUS_FAILED, null, $event->fresh());
        }
    }
}

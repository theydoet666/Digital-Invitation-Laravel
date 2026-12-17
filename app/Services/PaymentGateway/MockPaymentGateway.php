<?php

namespace App\Services\PaymentGateway;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\GatewayTransactionStatus;
use App\Exceptions\InvalidGatewayPayloadException;
use App\Exceptions\InvalidWebhookSignatureException;
use App\Models\Payment;
use App\Models\PaymentProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Mock payment gateway KHUSUS testing.
 *
 * Driver ini tidak memanggil jaringan eksternal. Format payload dan signature
 * adalah format mock internal, bukan tiruan format provider tertentu.
 */
class MockPaymentGateway implements PaymentGatewayInterface
{
    /**
     * @var array<string, GatewayTransactionStatus>
     */
    private array $transactionStatuses = [];

    private PaymentGatewayStatusMapper $statusMapper;

    private WebhookSignatureVerifier $signatureVerifier;

    public function __construct(
        private readonly ?PaymentProvider $provider = null,
        ?PaymentGatewayStatusMapper $statusMapper = null,
        ?WebhookSignatureVerifier $signatureVerifier = null
    ) {
        $this->statusMapper = $statusMapper ?? app(PaymentGatewayStatusMapper::class);
        $this->signatureVerifier = $signatureVerifier ?? app(WebhookSignatureVerifier::class);
    }

    public function createTransaction(Payment $payment): PaymentGatewayTransaction
    {
        do {
            $reference = 'MOCK-'.strtoupper(Str::random(16));
        } while (Payment::query()->where('provider_reference', $reference)->exists());

        $this->transactionStatuses[$reference] = GatewayTransactionStatus::Pending;

        return new PaymentGatewayTransaction(
            providerReference: $reference,
            paymentUrl: $this->urlForReference($reference),
            status: GatewayTransactionStatus::Pending,
            raw: ['mock' => true],
        );
    }

    public function paymentUrl(Payment $payment): ?string
    {
        $reference = $payment->provider_reference;

        return is_string($reference) && $reference !== ''
            ? $this->urlForReference($reference)
            : null;
    }

    public function checkStatus(Payment $payment): GatewayTransactionStatus
    {
        $reference = (string) $payment->provider_reference;

        return $this->transactionStatuses[$reference] ?? GatewayTransactionStatus::Pending;
    }

    public function verifyWebhook(Request $request): PaymentGatewayWebhook
    {
        $secret = trim((string) ($this->provider?->credential('webhook_secret')
            ?? config('payment.gateway.mock.webhook_secret', '')));

        if ($secret === '') {
            throw new InvalidWebhookSignatureException('Webhook secret mock belum dikonfigurasi.');
        }

        $signature = $request->header('X-Mock-Signature');

        if (
            ! is_string($signature)
            || ! $this->signatureVerifier->verifyHmacSha256($request->getContent(), $signature, $secret)
        ) {
            throw new InvalidWebhookSignatureException('Signature webhook tidak valid.');
        }

        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload)) {
            throw new InvalidGatewayPayloadException('Payload webhook harus berupa JSON object.');
        }

        $eventId = $payload['event_id'] ?? null;
        $providerReference = $payload['provider_reference'] ?? null;
        $rawStatus = $payload['status'] ?? null;

        if (
            ! is_string($eventId) || trim($eventId) === ''
            || ! is_string($providerReference) || trim($providerReference) === ''
            || ! is_string($rawStatus) || trim($rawStatus) === ''
        ) {
            throw new InvalidGatewayPayloadException('Payload webhook mock membutuhkan event_id, provider_reference, dan status.');
        }

        $statusMap = (array) config('payment.gateway.mock.status_map', []);

        return new PaymentGatewayWebhook(
            eventId: trim($eventId),
            providerReference: trim($providerReference),
            status: $this->statusMapper->mapRawStatus($rawStatus, $statusMap),
            payload: $payload,
            rawStatus: $rawStatus,
        );
    }

    public function supportsCancel(): bool
    {
        return true;
    }

    public function cancel(Payment $payment): GatewayTransactionStatus
    {
        $reference = (string) $payment->provider_reference;

        if ($reference === '') {
            throw new InvalidGatewayPayloadException('Transaksi gateway tidak memiliki referensi.');
        }

        $this->transactionStatuses[$reference] = GatewayTransactionStatus::Cancelled;

        return GatewayTransactionStatus::Cancelled;
    }

    /**
     * Hanya untuk testing: atur status transaksi mock sebelum checkStatus dipanggil.
     */
    public function setTransactionStatus(string $providerReference, GatewayTransactionStatus $status): void
    {
        $this->transactionStatuses[$providerReference] = $status;
    }

    private function urlForReference(string $reference): string
    {
        $baseUrl = rtrim((string) config('payment.gateway.mock.base_url', 'https://mock-gateway.test'), '/');

        return $baseUrl.'/pay/'.$reference;
    }
}

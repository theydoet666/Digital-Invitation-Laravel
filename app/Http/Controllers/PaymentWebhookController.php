<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidGatewayPayloadException;
use App\Exceptions\InvalidWebhookSignatureException;
use App\Exceptions\PaymentGatewayNotConfiguredException;
use App\Exceptions\UnsupportedGatewayOperationException;
use App\Services\PaymentWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentWebhookService $webhookService
    ) {}

    public function handle(Request $request, string $provider): JsonResponse
    {
        try {
            $result = $this->webhookService->handle($provider, $request);

            return response()->json($result->toArray(), $result->httpStatus());
        } catch (InvalidWebhookSignatureException) {
            Log::warning('payment.webhook.invalid_signature', [
                'provider' => $provider,
            ]);

            return response()->json(['message' => 'Invalid webhook signature.'], 401);
        } catch (InvalidGatewayPayloadException) {
            Log::warning('payment.webhook.invalid_payload', [
                'provider' => $provider,
            ]);

            return response()->json(['message' => 'Invalid webhook payload.'], 422);
        } catch (PaymentGatewayNotConfiguredException|UnsupportedGatewayOperationException) {
            Log::warning('payment.webhook.provider_unavailable', [
                'provider' => $provider,
            ]);

            return response()->json(['message' => 'Payment provider unavailable.'], 404);
        } catch (Throwable $exception) {
            Log::error('payment.webhook.unexpected_error', [
                'provider' => $provider,
                'exception' => $exception::class,
            ]);

            return response()->json(['message' => 'Webhook processing error.'], 500);
        }
    }
}

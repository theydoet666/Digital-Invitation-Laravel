<?php

namespace App\Services\PaymentGateway;

/**
 * Helper verifikasi signature generik berbasis HMAC SHA-256.
 *
 * Format header/payload tetap menjadi tanggung jawab masing-masing driver
 * provider. Helper ini tidak mengasumsikan format webhook provider tertentu.
 */
class WebhookSignatureVerifier
{
    public function hmacSha256(string $payload, string $secret): string
    {
        return hash_hmac('sha256', $payload, $secret);
    }

    public function verifyHmacSha256(string $payload, ?string $providedSignature, string $secret): bool
    {
        if ($secret === '' || ! is_string($providedSignature)) {
            return false;
        }

        $providedSignature = strtolower(trim($providedSignature));

        if ($providedSignature === '') {
            return false;
        }

        return hash_equals($this->hmacSha256($payload, $secret), $providedSignature);
    }
}

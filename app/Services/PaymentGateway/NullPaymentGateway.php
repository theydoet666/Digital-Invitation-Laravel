<?php

namespace App\Services\PaymentGateway;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\GatewayTransactionStatus;
use App\Exceptions\PaymentGatewayNotConfiguredException;
use App\Models\Payment;
use App\Models\PaymentProvider;
use Illuminate\Http\Request;

/**
 * Driver default ketika belum ada payment gateway yang dipilih.
 * Semua operasi transaksi akan gagal dengan jelas, bukan berpura-pura berhasil.
 */
class NullPaymentGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly ?PaymentProvider $provider = null,
        private readonly ?PaymentGatewayStatusMapper $statusMapper = null
    ) {}

    public function createTransaction(Payment $payment): PaymentGatewayTransaction
    {
        $this->notConfigured();
    }

    public function paymentUrl(Payment $payment): ?string
    {
        return null;
    }

    public function checkStatus(Payment $payment): GatewayTransactionStatus
    {
        $this->notConfigured();
    }

    public function verifyWebhook(Request $request): PaymentGatewayWebhook
    {
        $this->notConfigured();
    }

    public function supportsCancel(): bool
    {
        return false;
    }

    public function cancel(Payment $payment): GatewayTransactionStatus
    {
        $this->notConfigured();
    }

    private function notConfigured(): never
    {
        throw new PaymentGatewayNotConfiguredException('Payment gateway belum dikonfigurasi. Gunakan transfer manual atau konfigurasikan provider gateway terlebih dahulu.');
    }
}

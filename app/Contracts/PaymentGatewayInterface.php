<?php

namespace App\Contracts;

use App\Enums\GatewayTransactionStatus;
use App\Models\Payment;
use App\Services\PaymentGateway\PaymentGatewayTransaction;
use App\Services\PaymentGateway\PaymentGatewayWebhook;
use Illuminate\Http\Request;

interface PaymentGatewayInterface
{
    /**
     * Buat transaksi di provider dan kembalikan referensi + URL pembayaran.
     */
    public function createTransaction(Payment $payment): PaymentGatewayTransaction;

    /**
     * URL halaman pembayaran untuk transaksi yang sudah dibuat.
     */
    public function paymentUrl(Payment $payment): ?string;

    /**
     * Cek status transaksi langsung ke provider (server-to-server).
     */
    public function checkStatus(Payment $payment): GatewayTransactionStatus;

    /**
     * Verifikasi signature webhook lalu normalisasi payload.
     *
     * Implementasi driver wajib memverifikasi signature terlebih dahulu dan
     * melempar InvalidWebhookSignatureException bila tidak valid.
     */
    public function verifyWebhook(Request $request): PaymentGatewayWebhook;

    /**
     * Apakah driver mendukung pembatalan transaksi.
     */
    public function supportsCancel(): bool;

    /**
     * Batalkan transaksi di provider dan kembalikan status normalisasinya.
     */
    public function cancel(Payment $payment): GatewayTransactionStatus;
}

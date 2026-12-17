<?php

use App\Services\PaymentGateway\MockPaymentGateway;
use App\Services\PaymentGateway\NullPaymentGateway;

return [
    /*
    |--------------------------------------------------------------------------
    | Batas waktu pembayaran order (jam)
    |--------------------------------------------------------------------------
    | Order yang belum dibayar akan ditandai expired setelah batas ini lewat.
    */
    'order_expiry_hours' => (int) env('PAYMENT_ORDER_EXPIRY_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Dasar perhitungan masa aktif subscription
    |--------------------------------------------------------------------------
    | Nilai default "payment": masa aktif dihitung sejak pembayaran
    | diverifikasi admin. Nilai lain yang didukung: "publish" (sejak
    | undangan diterbitkan; fallback ke waktu aktivasi bila belum publish).
    | Opsi kebijakan dapat diubah di satu tempat ini tanpa mengubah controller.
    */
    'subscription_start_basis' => env('PAYMENT_SUBSCRIPTION_START_BASIS', 'payment'),

    /*
    |--------------------------------------------------------------------------
    | Rekening tujuan transfer manual
    |--------------------------------------------------------------------------
    | Diisi melalui environment/secret manager, bukan hardcode di kode.
    */
    'manual_transfer' => [
        'bank_name' => env('MANUAL_TRANSFER_BANK_NAME'),
        'account_number' => env('MANUAL_TRANSFER_ACCOUNT_NUMBER'),
        'account_holder' => env('MANUAL_TRANSFER_ACCOUNT_HOLDER'),
        'notes' => env('MANUAL_TRANSFER_NOTES'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment gateway abstraction
    |--------------------------------------------------------------------------
    | Provider belum dipilih. Driver dipetakan berdasarkan kode driver yang
    | sama dengan kolom payment_providers.code. "null" adalah default aman
    | ketika belum ada gateway aktif, sedangkan "mock" hanya boleh dipakai
    | pada environment testing.
    |
    | Kredensial provider (termasuk webhook secret) disimpan terenkripsi pada
    | kolom payment_providers.credentials dan tidak boleh ditulis di sini.
    */
    'gateway' => [
        'default' => env('PAYMENT_GATEWAY_DRIVER', 'null'),

        'drivers' => [
            'null' => NullPaymentGateway::class,
            'mock' => MockPaymentGateway::class,
        ],

        // Konfigurasi khusus driver mock (testing). Bukan format provider nyata.
        'mock' => [
            'base_url' => env('MOCK_PAYMENT_GATEWAY_URL', 'https://mock-gateway.test'),
            'webhook_secret' => env('MOCK_PAYMENT_WEBHOOK_SECRET'),
            'status_map' => [
                'pending' => 'pending',
                'paid' => 'paid',
                'settlement' => 'paid',
                'failed' => 'failed',
                'expired' => 'expired',
                'cancelled' => 'cancelled',
                'refunded' => 'refunded',
            ],
        ],
    ],
];

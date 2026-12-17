<?php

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
    | diverifikasi admin. Opsi kebijakan lain dapat diubah di satu tempat ini
    | tanpa mengubah controller.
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
];

<?php

namespace App\Enums;

/**
 * Status transaksi gateway yang sudah dinormalisasi.
 *
 * Setiap driver gateway wajib memetakan status mentah provider ke enum ini.
 * Status yang tidak dikenali wajib dipetakan ke Unknown agar tidak pernah
 * memicu aktivasi subscription.
 */
enum GatewayTransactionStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Unknown = 'unknown';
}

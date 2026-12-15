<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Submitted = 'submitted';
    case Paid = 'paid';
    case Rejected = 'rejected';
    case Failed = 'failed';
    case Expired = 'expired';
    case Refunded = 'refunded';
}

<?php

namespace App\Enums;

enum PaymentOutcome: string
{
    case Paid = 'paid';
    case Pending = 'pending';
    case Failed = 'failed';
}

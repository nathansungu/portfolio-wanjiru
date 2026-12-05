<?php

namespace App\Enums;

enum PaymentMethod: string
{
    /** Online checkout: STK push, confirmed by Safaricom. */
    case Mpesa = 'mpesa';

    /** Offline payments the owner records by hand. */
    case MpesaManual = 'mpesa_manual';
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Mpesa => 'M-Pesa',
            self::MpesaManual => 'M-Pesa (manual)',
            self::Cash => 'Cash',
            self::BankTransfer => 'Bank transfer',
        };
    }

    /** Methods the owner can record a payment with. Never accepted at checkout. */
    public static function manual(): array
    {
        return [self::MpesaManual, self::Cash, self::BankTransfer];
    }
}

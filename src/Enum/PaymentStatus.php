<?php

namespace App\Enum;

enum PaymentStatus: string
{
    case Open          = 'open';
    case DepositPaid   = 'deposit_paid';
    case PartiallyPaid = 'partially_paid';
    case Paid          = 'paid';
    case Cancelled     = 'cancelled';
    case Refunded      = 'refunded';

    public function label(): string
    {
        return match($this) {
            self::Open          => 'Offen',
            self::DepositPaid   => 'Anzahlung erhalten',
            self::PartiallyPaid => 'Teilbezahlt',
            self::Paid          => 'Bezahlt',
            self::Cancelled     => 'Storniert',
            self::Refunded      => 'Erstattet',
        };
    }

}

<?php

namespace App\Enum;

enum InvoiceStatus: string
{
    case Draft     = 'draft';
    case Created   = 'created';
    case Sent      = 'sent';
    case Paid      = 'paid';
    case Overdue   = 'overdue';
    case Cancelled = 'cancelled';
    case Error     = 'error';

    public function label(): string
    {
        return match($this) {
            self::Draft     => 'Entwurf',
            self::Created   => 'Erstellt',
            self::Sent      => 'Versendet',
            self::Paid      => 'Bezahlt',
            self::Overdue   => 'Überfällig',
            self::Cancelled => 'Storniert',
            self::Error     => 'Fehler',
        };
    }

}

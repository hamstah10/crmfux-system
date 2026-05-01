<?php

namespace App\Enum;

enum QuoteStatus: string
{
    case Draft    = 'draft';
    case Sent     = 'sent';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Expired  = 'expired';

    public function label(): string
    {
        return match($this) {
            self::Draft    => 'Entwurf',
            self::Sent     => 'Versendet',
            self::Accepted => 'Angenommen',
            self::Rejected => 'Abgelehnt',
            self::Expired  => 'Abgelaufen',
        };
    }

}

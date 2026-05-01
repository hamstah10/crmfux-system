<?php

namespace App\Enum;

enum InvoiceProvider: string
{
    case Internal    = 'internal';
    case Lexoffice   = 'lexoffice';
    case SevDesk     = 'sevdesk';
    case DatevExport = 'datev_export';

    public function label(): string
    {
        return match($this) {
            self::Internal    => 'Intern',
            self::Lexoffice   => 'Lexoffice',
            self::SevDesk     => 'SevDesk',
            self::DatevExport => 'DATEV Export',
        };
    }

}

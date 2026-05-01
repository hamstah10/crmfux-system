<?php

namespace App\Enum;

enum LeadStatus: string
{
    case New        = 'new';
    case Contacted  = 'contacted';
    case InProgress = 'in_progress';
    case Qualified  = 'qualified';
    case Converted  = 'converted';
    case Lost       = 'lost';
    case Spam       = 'spam';

    public function label(): string
    {
        return match($this) {
            self::New        => 'Neu',
            self::Contacted  => 'Kontaktiert',
            self::InProgress => 'In Bearbeitung',
            self::Qualified  => 'Qualifiziert',
            self::Converted  => 'Konvertiert',
            self::Lost       => 'Verloren',
            self::Spam       => 'Spam',
        };
    }

    public function badgeColor(): string
    {
        return match($this) {
            self::New        => 'primary',
            self::Contacted  => 'warning',
            self::InProgress => 'warning',
            self::Qualified  => 'info',
            self::Converted  => 'success',
            self::Lost       => 'danger',
            self::Spam       => 'secondary',
        };
    }
}

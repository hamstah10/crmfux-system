<?php

namespace App\Enum;

enum OrderStatus: string
{
    case Pending    = 'pending';
    case InProgress = 'in_progress';
    case Completed  = 'completed';
    case Cancelled  = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::Pending    => 'Offen',
            self::InProgress => 'In Bearbeitung',
            self::Completed  => 'Abgeschlossen',
            self::Cancelled  => 'Storniert',
        };
    }

}

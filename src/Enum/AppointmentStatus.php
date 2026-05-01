<?php

namespace App\Enum;

enum AppointmentStatus: string
{
    case Scheduled = 'scheduled';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::Scheduled => 'Geplant',
            self::Confirmed => 'Bestätigt',
            self::Completed => 'Abgeschlossen',
            self::Cancelled => 'Abgesagt',
        };
    }

}

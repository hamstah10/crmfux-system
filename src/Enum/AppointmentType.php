<?php

namespace App\Enum;

enum AppointmentType: string
{
    case Consultation    = 'consultation';
    case PhoneCall       = 'phone_call';
    case VehicleDropoff  = 'vehicle_dropoff';
    case TuningSession   = 'tuning_appointment';
    case TestDrive       = 'test_drive';
    case FollowUpCheck   = 'follow_up_check';
    case Other           = 'other';

    public function label(): string
    {
        return match($this) {
            self::Consultation   => 'Beratung',
            self::PhoneCall      => 'Telefonat',
            self::VehicleDropoff => 'Fahrzeugannahme',
            self::TuningSession  => 'Chiptuning-Termin',
            self::TestDrive      => 'Probefahrt',
            self::FollowUpCheck  => 'Nachkontrolle',
            self::Other          => 'Sonstiges',
        };
    }

}

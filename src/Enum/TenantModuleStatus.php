<?php

namespace App\Enum;

enum TenantModuleStatus: string
{
    case Active   = 'active';
    case Inactive = 'inactive';
    case Trial    = 'trial';
    case Cancelled = 'cancelled';
    case Expired  = 'expired';
    case PastDue  = 'past_due';

    public function label(): string
    {
        return match($this) {
            self::Active    => 'Aktiv',
            self::Inactive  => 'Inaktiv',
            self::Trial     => 'Trial',
            self::Cancelled => 'Gekündigt',
            self::Expired   => 'Abgelaufen',
            self::PastDue   => 'Überfällig',
        };
    }

    public function isEnabled(): bool
    {
        return in_array($this, [self::Active, self::Trial], true);
    }
}

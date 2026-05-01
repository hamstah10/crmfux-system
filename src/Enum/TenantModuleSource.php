<?php

namespace App\Enum;

enum TenantModuleSource: string
{
    case Plan      = 'plan';
    case Addon     = 'addon';
    case Manual    = 'manual';
    case Trial     = 'trial';
    case Promotion = 'promotion';
    case System    = 'system';

    public function label(): string
    {
        return match($this) {
            self::Plan      => 'Paket',
            self::Addon     => 'Add-on',
            self::Manual    => 'Manuell',
            self::Trial     => 'Trial',
            self::Promotion => 'Aktion',
            self::System    => 'System',
        };
    }
}

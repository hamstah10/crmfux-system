<?php

namespace App\Enum;

enum ModuleCategory: string
{
    case Core        = 'core';
    case Sales       = 'sales';
    case Operations  = 'operations';
    case Billing     = 'billing';
    case Marketing   = 'marketing';
    case Automation  = 'automation';
    case Data        = 'data';
    case Analytics   = 'analytics';
    case Integration = 'integration';
    case Storage     = 'storage';
    case Enterprise  = 'enterprise';

    public function label(): string
    {
        return match($this) {
            self::Core        => 'Core',
            self::Sales       => 'Vertrieb',
            self::Operations  => 'Betrieb',
            self::Billing     => 'Abrechnung',
            self::Marketing   => 'Marketing',
            self::Automation  => 'Automatisierung',
            self::Data        => 'Daten',
            self::Analytics   => 'Analytics',
            self::Integration => 'Integration',
            self::Storage     => 'Speicher',
            self::Enterprise  => 'Enterprise',
        };
    }
}

<?php

namespace App\Enum;

enum AddonBillingType: string
{
    case Monthly       = 'monthly';
    case Yearly        = 'yearly';
    case OneTime       = 'one_time';
    case UsageBased    = 'usage_based';
    case QuantityBased = 'quantity_based';

    public function label(): string
    {
        return match($this) {
            self::Monthly       => 'Monatlich',
            self::Yearly        => 'Jährlich',
            self::OneTime       => 'Einmalig',
            self::UsageBased    => 'Nutzungsbasiert',
            self::QuantityBased => 'Mengenbasiert',
        };
    }
}

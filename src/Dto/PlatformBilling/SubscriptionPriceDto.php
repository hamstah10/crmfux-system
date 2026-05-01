<?php

namespace App\Dto\PlatformBilling;

final class SubscriptionPriceDto
{
    public function __construct(
        public readonly MoneyDto $basePlan,
        public readonly MoneyDto $addons,
        public readonly MoneyDto $discount,
        public readonly MoneyDto $total,
        public readonly string   $currency = 'EUR',
        public readonly string   $interval = 'monthly',
        /** @var array<string, MoneyDto> */
        public readonly array    $addonBreakdown = [],
    ) {}

    public static function fromBase(MoneyDto $base, string $interval = 'monthly', string $currency = 'EUR'): self
    {
        return new self(
            basePlan:  $base,
            addons:    MoneyDto::zero($currency),
            discount:  MoneyDto::zero($currency),
            total:     $base,
            currency:  $currency,
            interval:  $interval,
        );
    }
}

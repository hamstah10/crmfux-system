<?php

namespace App\Dto\PlatformBilling;

final class MoneyDto
{
    public function __construct(
        public readonly float $net,
        public readonly float $tax,
        public readonly float $gross,
        public readonly string $currency = 'EUR',
        public readonly float $taxRate = 19.0,
    ) {}

    public static function fromNet(float $net, float $taxRate = 19.0, string $currency = 'EUR'): self
    {
        $tax   = round($net * $taxRate / 100, 2);
        $gross = round($net + $tax, 2);
        return new self($net, $tax, $gross, $currency, $taxRate);
    }

    public static function zero(string $currency = 'EUR'): self
    {
        return new self(0.0, 0.0, 0.0, $currency);
    }

    public function add(self $other): self
    {
        return new self(
            round($this->net + $other->net, 2),
            round($this->tax + $other->tax, 2),
            round($this->gross + $other->gross, 2),
            $this->currency,
            $this->taxRate,
        );
    }

    public function format(): string
    {
        return number_format($this->gross, 2, ',', '.') . ' ' . $this->currency;
    }
}

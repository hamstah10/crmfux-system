<?php

namespace App\Dto\Analytics;

class MetricCardDto
{
    public string $label       = '';
    public int|float|string $value = 0;
    public int|float|null $previousValue = null;
    public ?float $changePercent  = null;
    public ?string $unit          = null;
    public ?string $icon          = null;
    public string $colorClass     = 'primary';

    public static function make(string $label, int|float|string $value, ?string $unit = null, ?string $icon = null, string $color = 'primary'): self
    {
        $dto = new self();
        $dto->label      = $label;
        $dto->value      = $value;
        $dto->unit       = $unit;
        $dto->icon       = $icon;
        $dto->colorClass = $color;
        return $dto;
    }

    public function withChange(int|float $previous): self
    {
        $this->previousValue = $previous;
        if ($previous > 0) {
            $this->changePercent = round(((float)$this->value - $previous) / $previous * 100, 1);
        }
        return $this;
    }
}

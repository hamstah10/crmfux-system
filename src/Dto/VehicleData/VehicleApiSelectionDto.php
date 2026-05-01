<?php

namespace App\Dto\VehicleData;

class VehicleApiSelectionDto
{
    public function __construct(
        public readonly int|string $typeId,
        public readonly string $typeName,
        public readonly int|string $brandId,
        public readonly string $brandName,
        public readonly int|string $seriesId,
        public readonly string $seriesName,
        public readonly int|string $modelId,
        public readonly string $modelName,
        public readonly int|string $engineId,
        public readonly string $engineName,

        public readonly int|string|null $stageId = null,
        public readonly ?string $stageName = null,

        public readonly ?int $stockHp = null,
        public readonly ?int $stockNm = null,
        public readonly ?int $tunedHp = null,
        public readonly ?int $tunedNm = null,
        public readonly ?int $powerGainHp = null,
        public readonly ?int $torqueGainNm = null,

        public readonly ?string $fuelType = null,
        public readonly ?string $gearboxType = null,
        public readonly ?int $engineDisplacement = null,
        public readonly ?string $engineCode = null,

        public readonly ?array $ecuData = null,
        public readonly ?array $ecuOptions = null,
        public readonly ?array $gearboxData = null,

        public readonly ?string $priceNet = null,
        public readonly ?string $priceGross = null,
        public readonly string $currency = 'EUR',

        public readonly ?string $templateVariant = null,
        public readonly ?string $contextKey = null,
        public readonly ?string $poolKey = null,

        public readonly array $rawEngineDetails = [],
        public readonly ?array $rawStageData = null,
    ) {}

    public function getEcuManufacturer(): ?string
    {
        if (!is_array($this->ecuData) || empty($this->ecuData)) {
            return null;
        }
        $first = $this->ecuData[0] ?? $this->ecuData;
        return (string)($first['manufacturer'] ?? $first['brand'] ?? $first['name'] ?? '') ?: null;
    }

    public function getEcuType(): ?string
    {
        if (!is_array($this->ecuData) || empty($this->ecuData)) {
            return null;
        }
        $first = $this->ecuData[0] ?? $this->ecuData;
        return (string)($first['type'] ?? $first['ecu_type'] ?? $first['name'] ?? '') ?: null;
    }

    public function hasPricing(): bool
    {
        return $this->priceNet !== null || $this->priceGross !== null;
    }

    public function hasStage(): bool
    {
        return $this->stageId !== null && $this->stageName !== null;
    }

    public function getStageIdAsString(): ?string
    {
        return $this->stageId !== null ? (string)$this->stageId : null;
    }

    public function getEngineIdAsString(): string
    {
        return (string)$this->engineId;
    }

    public function getPowerGain(): ?int
    {
        if ($this->stockHp !== null && $this->tunedHp !== null) {
            return $this->tunedHp - $this->stockHp;
        }
        return $this->powerGainHp;
    }

    public function getTorqueGain(): ?int
    {
        if ($this->stockNm !== null && $this->tunedNm !== null) {
            return $this->tunedNm - $this->stockNm;
        }
        return $this->torqueGainNm;
    }
}

<?php

namespace App\Service\VehicleData;

use App\Entity\CRM\Lead;
use App\Entity\CRM\Quote;
use App\Entity\CRM\Vehicle;
use App\Entity\VehicleData\StageSelection;
use App\Service\Tenant\TenantContext;

class StageDataService
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    public function extractStages(array $engineDetails): array
    {
        $stages = $engineDetails['stages'] ?? [];
        if (!is_array($stages)) {
            return [];
        }

        return array_values(array_filter($stages, static fn ($stage) => is_array($stage)));
    }

    public function getStageById(array $engineDetails, int|string $stageId): ?array
    {
        foreach ($this->extractStages($engineDetails) as $stage) {
            if ((string)($stage['id'] ?? '') === (string)$stageId) {
                return $stage;
            }
        }

        return null;
    }

    public function createStageSelectionFromApiData(array $stage, ?Lead $lead = null, ?Vehicle $vehicle = null, ?Quote $quote = null): StageSelection
    {
        $selection = new StageSelection();
        $selection->setTenant($this->tenantContext->requireTenant());
        $selection->setLead($lead);
        $selection->setVehicle($vehicle);
        $selection->setQuote($quote);
        $selection->setExternalStageId(isset($stage['id']) ? (string)$stage['id'] : null);
        $selection->setStageName((string)($stage['name'] ?? 'Stage'));
        $selection->setStageKey($stage['key'] ?? null);
        $selection->setStockHp(isset($stage['stockHp']) ? (int)$stage['stockHp'] : null);
        $selection->setStockNm(isset($stage['stockNm']) ? (int)$stage['stockNm'] : null);
        $selection->setTunedHp(isset($stage['tunedHp']) ? (int)$stage['tunedHp'] : null);
        $selection->setTunedNm(isset($stage['tunedNm']) ? (int)$stage['tunedNm'] : null);

        if (isset($stage['stockHp'], $stage['tunedHp'])) {
            $selection->setPowerGainHp((int)$stage['tunedHp'] - (int)$stage['stockHp']);
        }
        if (isset($stage['stockNm'], $stage['tunedNm'])) {
            $selection->setTorqueGainNm((int)$stage['tunedNm'] - (int)$stage['stockNm']);
        }

        $selection->setPriceNet(isset($stage['priceNet']) ? (string)$stage['priceNet'] : null);
        $selection->setPriceGross(isset($stage['priceGross']) ? (string)$stage['priceGross'] : null);
        $selection->setCurrency((string)($stage['currency'] ?? 'EUR'));
        $selection->setRawData($stage);

        return $selection;
    }
}

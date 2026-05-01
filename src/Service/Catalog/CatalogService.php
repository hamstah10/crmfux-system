<?php

namespace App\Service\Catalog;

use App\Entity\Catalog\CatalogItem;
use App\Entity\CRM\Vehicle;
use App\Entity\Core\Tenant;
use App\Repository\Catalog\CatalogItemRepository;

class CatalogService
{
    public function __construct(private readonly CatalogItemRepository $repo) {}

    public function getActivePriceNet(CatalogItem $item): ?string
    {
        return $item->getActivePriceNet();
    }

    public function getPriceGross(CatalogItem $item): ?string
    {
        return number_format($item->getPriceGross(), 2, '.', '');
    }

    public function getMarginNet(CatalogItem $item): ?string
    {
        $marginNet = $item->getMarginNet();

        return $marginNet === null ? null : number_format($marginNet, 2, '.', '');
    }

    public function getMarginPercent(CatalogItem $item): ?float
    {
        return $item->getMarginPercent();
    }

    public function canBeUsedInQuote(CatalogItem $item): bool
    {
        return $item->getStatus() === CatalogItem::STATUS_ACTIVE
            && $item->getVisibility() !== CatalogItem::VISIBILITY_HIDDEN;
    }

    public function canBeShownInWidget(CatalogItem $item): bool
    {
        return $item->getStatus() === CatalogItem::STATUS_ACTIVE
            && in_array($item->getVisibility(), [CatalogItem::VISIBILITY_WIDGET, CatalogItem::VISIBILITY_PUBLIC], true);
    }

    public function matchesVehicle(CatalogItem $item, ?Vehicle $vehicle): bool
    {
        $rules = $item->getVehicleRules();
        if ($rules->isEmpty()) {
            return true;
        }

        $hasIncludeRules = false;
        $includedByRule = false;

        foreach ($rules as $rule) {
            $isIncludeRule = $rule->getRuleType() === 'include';
            if ($isIncludeRule) {
                $hasIncludeRules = true;
            }

            $vehicleTypeMatch = $rule->getVehicleType() === null
                || strcasecmp((string) $rule->getVehicleType(), (string) ($vehicle?->getServiceType() ?? '')) === 0;
            $brandMatch = $rule->getBrand() === null
                || strcasecmp((string) $rule->getBrand(), (string) ($vehicle?->getBrand() ?? '')) === 0;
            $modelMatch = $rule->getModel() === null
                || strcasecmp((string) $rule->getModel(), (string) ($vehicle?->getModel() ?? '')) === 0;
            $fuelMatch = $rule->getFuelType() === null
                || strcasecmp((string) $rule->getFuelType(), (string) ($vehicle?->getFuelType() ?? '')) === 0;
            $gearboxMatch = $rule->getGearboxType() === null
                || strcasecmp((string) $rule->getGearboxType(), (string) ($vehicle?->getGearboxType() ?? '')) === 0;
            $stageMatch = $rule->getStage() === null
                || strcasecmp((string) $rule->getStage(), (string) ($vehicle?->getStage() ?? '')) === 0;

            $hp = $vehicle?->getHorsePower();
            $hpMatch = ($rule->getMinHp() === null || ($hp !== null && $hp >= $rule->getMinHp()))
                && ($rule->getMaxHp() === null || ($hp !== null && $hp <= $rule->getMaxHp()));

            $matches = $vehicleTypeMatch && $brandMatch && $modelMatch && $fuelMatch && $gearboxMatch && $stageMatch && $hpMatch;
            if (!$matches) {
                continue;
            }

            if ($rule->getRuleType() === 'exclude') {
                return false;
            }

            if ($isIncludeRule) {
                $includedByRule = true;
            }
        }

        if ($hasIncludeRules) {
            return $includedByRule;
        }

        return true;
    }

    /** @return CatalogItem[] */
    public function getActiveItemsForTenant(Tenant $tenant): array
    {
        return $this->repo->findActiveForTenant($tenant);
    }

    /** @return CatalogItem[] */
    public function getWidgetVisibleItemsForTenant(Tenant $tenant, ?Vehicle $vehicle = null): array
    {
        $items = $this->repo->findWidgetVisibleForTenant($tenant);

        return array_values(array_filter($items, function (CatalogItem $item) use ($vehicle): bool {
            if ($item->isRequiresVehicle() && $vehicle === null) {
                return false;
            }

            return $this->matchesVehicle($item, $vehicle);
        }));
    }
}

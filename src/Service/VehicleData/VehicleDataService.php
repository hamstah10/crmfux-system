<?php

namespace App\Service\VehicleData;

use App\Entity\CRM\Lead;
use App\Entity\CRM\Quote;
use App\Entity\CRM\QuoteItem;
use App\Entity\CRM\Vehicle;

class VehicleDataService
{
    public function __construct(private readonly string $vehicleApiDefaultBaseUrl = 'https://verwaltung.tuningfux.de')
    {
    }

    public function normalizeImageUrl(?string $path, ?string $baseUrl = null): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $host = rtrim($baseUrl ?: $this->vehicleApiDefaultBaseUrl, '/');
        return $host . '/' . ltrim($path, '/');
    }

    public function normalizeType(array $item, ?string $baseUrl = null): array
    {
        return [
            'id' => $item['id'] ?? null,
            'name' => $item['name'] ?? '',
            'slug' => $item['slug'] ?? null,
            'image' => $this->normalizeImageUrl($item['image'] ?? null, $baseUrl),
            'icon' => $this->normalizeImageUrl($item['icon'] ?? ($item['image'] ?? null), $baseUrl),
        ];
    }

    public function normalizeBrand(array $item, ?string $baseUrl = null): array
    {
        return [
            'id' => $item['id'] ?? null,
            'name' => $item['name'] ?? '',
            'slug' => $item['slug'] ?? null,
            'image' => $this->normalizeImageUrl($item['image'] ?? null, $baseUrl),
            'icon' => $this->normalizeImageUrl($item['icon'] ?? ($item['image'] ?? null), $baseUrl),
        ];
    }

    public function normalizeSeries(array $item, ?string $baseUrl = null): array
    {
        return [
            'id' => $item['id'] ?? null,
            'name' => $item['name'] ?? '',
            'slug' => $item['slug'] ?? null,
            'image' => $this->normalizeImageUrl($item['image'] ?? null, $baseUrl),
            'icon' => $this->normalizeImageUrl($item['icon'] ?? ($item['image'] ?? null), $baseUrl),
        ];
    }

    public function normalizeModel(array $item, ?string $baseUrl = null): array
    {
        return [
            'id' => $item['id'] ?? null,
            'name' => $item['name'] ?? '',
            'slug' => $item['slug'] ?? null,
            'image' => $this->normalizeImageUrl($item['image'] ?? null, $baseUrl),
            'icon' => $this->normalizeImageUrl($item['icon'] ?? ($item['image'] ?? null), $baseUrl),
        ];
    }

    public function normalizeEngine(array $item): array
    {
        return [
            'id' => $item['id'] ?? null,
            'name' => $item['name'] ?? ($item['engine'] ?? ''),
            'engineCode' => $item['engineCode'] ?? null,
            'fuelType' => $item['fuelType'] ?? null,
            'stockHp' => $item['stockHp'] ?? null,
            'stockNm' => $item['stockNm'] ?? null,
            'raw' => $item,
        ];
    }

    public function normalizeEngineDetails(array $data): array
    {
        if (isset($data['vehicleType'])) {
            return $data;
        }

        return [
            'raw' => $data,
            'vehicleType' => $data['type'] ?? null,
            'brand' => $data['brand'] ?? null,
            'series' => $data['series'] ?? null,
            'model' => $data['model'] ?? null,
            'engine' => $data['engine'] ?? null,
            'stages' => $data['stages'] ?? [],
            'ecus' => $data['ecus'] ?? [],
            'ecuOptions' => $data['ecuOptions'] ?? [],
            'gearboxes' => $data['gearboxes'] ?? [],
        ];
    }

    public function applyEngineDetailsToVehicle(Vehicle $vehicle, array $engineDetails): Vehicle
    {
        $vehicle->setBrand((string)($engineDetails['brand']['name'] ?? $engineDetails['brand'] ?? $vehicle->getBrand()));
        $vehicle->setModel((string)($engineDetails['model']['name'] ?? $engineDetails['model'] ?? $vehicle->getModel()));
        $vehicle->setSeries($engineDetails['series']['name'] ?? $engineDetails['series'] ?? $vehicle->getSeries());
        $vehicle->setGeneration($engineDetails['generation'] ?? $vehicle->getGeneration());
        $vehicle->setEngine($engineDetails['engine']['name'] ?? $engineDetails['engine'] ?? $vehicle->getEngine());
        $vehicle->setEngineCode($engineDetails['engineCode'] ?? $vehicle->getEngineCode());
        $vehicle->setFuelType($engineDetails['fuelType'] ?? $vehicle->getFuelType());
        $vehicle->setGearboxType($engineDetails['gearboxType'] ?? $vehicle->getGearboxType());
        $vehicle->setStockHp(isset($engineDetails['stockHp']) ? (int)$engineDetails['stockHp'] : $vehicle->getStockHp());
        $vehicle->setStockNm(isset($engineDetails['stockNm']) ? (int)$engineDetails['stockNm'] : $vehicle->getStockNm());
        $vehicle->setApiSource('tuningfux');
        $vehicle->setApiVehicleId(isset($engineDetails['engineId']) ? (string)$engineDetails['engineId'] : $vehicle->getApiVehicleId());
        $vehicle->setApiRawData($engineDetails);

        return $vehicle;
    }

    public function applyEngineDetailsToLead(Lead $lead, array $engineDetails): Lead
    {
        $lead->setVehicleMake((string)($engineDetails['brand']['name'] ?? $engineDetails['brand'] ?? $lead->getVehicleMake()));
        $lead->setVehicleModel((string)($engineDetails['model']['name'] ?? $engineDetails['model'] ?? $lead->getVehicleModel()));
        $lead->setVehicleGeneration($engineDetails['series']['name'] ?? $engineDetails['series'] ?? $lead->getVehicleGeneration());
        $lead->setVehicleEngine($engineDetails['engine']['name'] ?? $engineDetails['engine'] ?? $lead->getVehicleEngine());
        $lead->setVehicleFuelType($engineDetails['fuelType'] ?? $lead->getVehicleFuelType());
        $lead->setVehicleGearbox($engineDetails['gearboxType'] ?? $lead->getVehicleGearbox());
        $lead->setStockHp(isset($engineDetails['stockHp']) ? (int)$engineDetails['stockHp'] : $lead->getStockHp());
        $lead->setStockNm(isset($engineDetails['stockNm']) ? (int)$engineDetails['stockNm'] : $lead->getStockNm());
        $lead->setApiVehicleId(isset($engineDetails['engineId']) ? (string)$engineDetails['engineId'] : $lead->getApiVehicleId());
        $lead->setApiRawData($engineDetails);

        return $lead;
    }

    public function createQuoteItemFromStage(Quote $quote, array $stage): QuoteItem
    {
        $item = new QuoteItem();
        $vehicleName = $quote->getVehicle()?->getVehicleSummary() ?: 'Fahrzeug';
        $stageName = $stage['name'] ?? $stage['stageName'] ?? 'Stage';

        $item->setDescription(sprintf('Chiptuning %s - %s', $stageName, $vehicleName));
        $item->setServiceType($stage['serviceType'] ?? 'chiptuning');
        $item->setStage($stage['key'] ?? $stage['stageKey'] ?? null);
        $item->setQuantity('1.00');
        $item->setUnitPrice((string)($stage['priceNet'] ?? '0.00'));
        $item->setTaxRate((string)($stage['taxRate'] ?? '19.00'));
        $item->calculateTotals();
        $item->setQuote($quote);

        return $item;
    }
}

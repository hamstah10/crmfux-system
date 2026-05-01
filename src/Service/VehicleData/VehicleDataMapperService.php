<?php

namespace App\Service\VehicleData;

use App\Dto\VehicleData\VehicleApiSelectionDto;
use App\Entity\Core\ActivityLog;
use App\Entity\Core\Tenant;
use App\Entity\Core\User;
use App\Entity\CRM\Customer;
use App\Entity\CRM\Lead;
use App\Entity\CRM\Quote;
use App\Entity\CRM\QuoteItem;
use App\Entity\CRM\Vehicle;
use App\Entity\VehicleData\ApiVehicleReference;
use App\Entity\VehicleData\StageSelection;
use App\Enum\LeadStatus;
use Doctrine\ORM\EntityManagerInterface;

class VehicleDataMapperService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly VehicleApiClient $apiClient,
    ) {}

    public function createSelectionDtoFromEngineDetails(
        array $engineDetails,
        ?array $stage = null,
        ?array $selectionContext = [],
    ): VehicleApiSelectionDto {
        $engine = $engineDetails['engine'] ?? [];
        $brand  = $engineDetails['brand']  ?? [];
        $series = $engineDetails['series'] ?? [];
        $model  = $engineDetails['model']  ?? [];
        $ecus   = $engineDetails['ecus']   ?? [];
        $gearboxes = $engineDetails['gearboxes'] ?? [];

        $stockHp = $this->intVal($engine['stock_hp'] ?? $engine['stockHp'] ?? null);
        $stockNm = $this->intVal($engine['stock_nm'] ?? $engine['stockNm'] ?? null);

        $tunedHp = null;
        $tunedNm = null;
        $priceNet = null;
        $priceGross = null;
        $stageId = null;
        $stageName = null;
        $rawStageData = null;

        if ($stage !== null) {
            $stageId   = $stage['id'] ?? $stage['stage_id'] ?? null;
            $stageName = (string)($stage['name'] ?? $stage['label'] ?? '');
            $tunedHp   = $this->intVal($stage['tuned_hp'] ?? $stage['tunedHp'] ?? $stage['hp'] ?? null);
            $tunedNm   = $this->intVal($stage['tuned_nm'] ?? $stage['tunedNm'] ?? $stage['nm'] ?? null);
            $priceNet   = $this->strVal($stage['price_net'] ?? $stage['priceNet'] ?? $stage['price'] ?? null);
            $priceGross = $this->strVal($stage['price_gross'] ?? $stage['priceGross'] ?? null);
            $rawStageData = $stage;
        }

        $powerGain   = ($stockHp !== null && $tunedHp !== null) ? ($tunedHp - $stockHp) : null;
        $torqueGain  = ($stockNm !== null && $tunedNm !== null) ? ($tunedNm - $stockNm) : null;

        return new VehicleApiSelectionDto(
            typeId:      $selectionContext['typeId']   ?? ($engine['type_id'] ?? 0),
            typeName:    $selectionContext['typeName'] ?? '',
            brandId:     $brand['id'] ?? $selectionContext['brandId'] ?? 0,
            brandName:   (string)($brand['name'] ?? $selectionContext['brandName'] ?? ''),
            seriesId:    $series['id'] ?? $selectionContext['seriesId'] ?? 0,
            seriesName:  (string)($series['name'] ?? $selectionContext['seriesName'] ?? ''),
            modelId:     $model['id'] ?? $selectionContext['modelId'] ?? 0,
            modelName:   (string)($model['name'] ?? $selectionContext['modelName'] ?? ''),
            engineId:    $engine['id'] ?? 0,
            engineName:  (string)($engine['name'] ?? ''),
            stageId:     $stageId,
            stageName:   $stageName ?: null,
            stockHp:     $stockHp,
            stockNm:     $stockNm,
            tunedHp:     $tunedHp,
            tunedNm:     $tunedNm,
            powerGainHp: $powerGain,
            torqueGainNm: $torqueGain,
            fuelType:    (string)($engine['fuel_type'] ?? $engine['fuelType'] ?? '') ?: null,
            gearboxType: null,
            engineDisplacement: $this->intVal($engine['displacement'] ?? $engine['engineDisplacement'] ?? null),
            engineCode:  (string)($engine['engine_code'] ?? $engine['engineCode'] ?? '') ?: null,
            ecuData:     is_array($ecus) && count($ecus) > 0 ? $ecus : null,
            ecuOptions:  null,
            gearboxData: is_array($gearboxes) && count($gearboxes) > 0 ? $gearboxes : null,
            priceNet:    $priceNet,
            priceGross:  $priceGross,
            currency:    'EUR',
            templateVariant: $selectionContext['templateVariant'] ?? null,
            contextKey:  $selectionContext['contextKey'] ?? null,
            poolKey:     $selectionContext['poolKey'] ?? null,
            rawEngineDetails: $engineDetails,
            rawStageData: $rawStageData,
        );
    }

    public function applyToLead(Lead $lead, VehicleApiSelectionDto $dto): Lead
    {
        $lead->setVehicleMake($dto->brandName ?: $lead->getVehicleMake());
        $lead->setVehicleModel($dto->modelName ?: $lead->getVehicleModel());
        $lead->setVehicleGeneration($dto->seriesName ?: $lead->getVehicleGeneration());
        $lead->setVehicleEngine($dto->engineName ?: $lead->getVehicleEngine());
        $lead->setVehicleFuelType($dto->fuelType ?: $lead->getVehicleFuelType());
        $lead->setVehicleGearbox($dto->gearboxType ?: $lead->getVehicleGearbox());
        $lead->setApiVehicleId($dto->getEngineIdAsString());
        $lead->setApiRawData($dto->rawEngineDetails);

        if ($dto->stockHp !== null) $lead->setStockHp($dto->stockHp);
        if ($dto->stockNm !== null) $lead->setStockNm($dto->stockNm);
        if ($dto->tunedHp !== null) $lead->setTunedHp($dto->tunedHp);
        if ($dto->tunedNm !== null) $lead->setTunedNm($dto->tunedNm);
        if ($dto->hasStage())       $lead->setRequestedStage($dto->stageName);

        return $lead;
    }

    public function applyToVehicle(Vehicle $vehicle, VehicleApiSelectionDto $dto, string $mode = 'fill_missing'): Vehicle
    {
        $overwrite = in_array($mode, ['overwrite', 'performance_only', 'stage_only'], true);

        if ($mode === 'performance_only') {
            if ($dto->stockHp !== null) $vehicle->setStockHp($dto->stockHp);
            if ($dto->stockNm !== null) $vehicle->setStockNm($dto->stockNm);
            if ($dto->tunedHp !== null) $vehicle->setTunedHp($dto->tunedHp);
            if ($dto->tunedNm !== null) $vehicle->setTunedNm($dto->tunedNm);
            return $vehicle;
        }

        if ($mode === 'stage_only') {
            if ($dto->hasStage())       $vehicle->setStage($dto->stageName);
            if ($dto->stockHp !== null) $vehicle->setStockHp($dto->stockHp);
            if ($dto->stockNm !== null) $vehicle->setStockNm($dto->stockNm);
            if ($dto->tunedHp !== null) $vehicle->setTunedHp($dto->tunedHp);
            if ($dto->tunedNm !== null) $vehicle->setTunedNm($dto->tunedNm);
            return $vehicle;
        }

        $fill = fn(?string $existing, ?string $new) => ($overwrite || !$existing) ? ($new ?? $existing) : $existing;
        $fillInt = fn(?int $existing, ?int $new) => ($overwrite || $existing === null) ? ($new ?? $existing) : $existing;

        $vehicle->setBrand($fill($vehicle->getBrand(), $dto->brandName) ?? '');
        $vehicle->setModel($fill($vehicle->getModel(), $dto->modelName) ?? '');
        $vehicle->setGeneration($fill($vehicle->getGeneration(), $dto->seriesName));
        $vehicle->setSeries($fill($vehicle->getSeries(), $dto->seriesName));
        $vehicle->setEngine($fill($vehicle->getEngine(), $dto->engineName));
        $vehicle->setEngineCode($fill($vehicle->getEngineCode(), $dto->engineCode));
        $vehicle->setEngineDisplacement($fillInt($vehicle->getEngineDisplacement(), $dto->engineDisplacement));
        $vehicle->setFuelType($fill($vehicle->getFuelType(), $dto->fuelType));
        $vehicle->setGearboxType($fill($vehicle->getGearboxType(), $dto->gearboxType));
        $vehicle->setStockHp($fillInt($vehicle->getStockHp(), $dto->stockHp));
        $vehicle->setStockNm($fillInt($vehicle->getStockNm(), $dto->stockNm));
        $vehicle->setTunedHp($fillInt($vehicle->getTunedHp(), $dto->tunedHp));
        $vehicle->setTunedNm($fillInt($vehicle->getTunedNm(), $dto->tunedNm));

        if ($dto->hasStage()) {
            $vehicle->setStage($fill($vehicle->getStage(), $dto->stageName));
        }

        $ecuManufacturer = $dto->getEcuManufacturer();
        $ecuType = $dto->getEcuType();
        if ($ecuManufacturer) $vehicle->setEcuManufacturer($fill($vehicle->getEcuManufacturer(), $ecuManufacturer));
        if ($ecuType)         $vehicle->setEcuType($fill($vehicle->getEcuType(), $ecuType));

        $vehicle->setApiSource('tuningfux');
        $vehicle->setApiVehicleId($dto->getEngineIdAsString());
        $vehicle->setApiRawData($dto->rawEngineDetails);

        return $vehicle;
    }

    public function createVehicleFromSelection(Customer $customer, VehicleApiSelectionDto $dto, Tenant $tenant): Vehicle
    {
        $vehicle = new Vehicle();
        $vehicle->setTenant($tenant);
        $vehicle->setCustomer($customer);

        return $this->applyToVehicle($vehicle, $dto, 'overwrite');
    }

    public function createQuoteItemFromSelection(Quote $quote, VehicleApiSelectionDto $dto, ?string $manualPriceNet = null): QuoteItem
    {
        $item = new QuoteItem();
        $item->setQuote($quote);

        $title = sprintf(
            'Chiptuning %s – %s %s %s',
            $dto->stageName ?? 'Stage',
            $dto->brandName,
            $dto->modelName,
            $dto->engineName
        );
        $item->setTitle(trim($title));

        $desc = '';
        if ($dto->stockHp && $dto->stockNm && $dto->tunedHp && $dto->tunedNm) {
            $desc = sprintf(
                'Softwareoptimierung inkl. Leistungsanpassung von %d PS / %d Nm auf ca. %d PS / %d Nm.',
                $dto->stockHp, $dto->stockNm, $dto->tunedHp, $dto->tunedNm
            );
        } elseif ($dto->stageName) {
            $desc = sprintf('Softwareoptimierung %s für %s %s.', $dto->stageName, $dto->brandName, $dto->modelName);
        }
        $item->setDescription($desc);

        $priceNet = $manualPriceNet ?? $dto->priceNet ?? '0.00';
        $item->setUnitPrice($priceNet);
        $item->setQuantity('1.00');

        // Use tenant's default VAT rate if available
        $tenant = $quote->getTenant();
        $vatRate = '19.00';
        if ($tenant !== null && method_exists($tenant, 'getDefaultVatRate') && $tenant->getDefaultVatRate() !== null) {
            $vatRate = (string)$tenant->getDefaultVatRate();
        }
        $item->setTaxRate($vatRate);

        $item->setServiceType('chiptuning');
        if ($dto->stageName) $item->setStage($dto->stageName);
        $item->setPosition(count($quote->getItems()));
        $item->calculateTotals();

        return $item;
    }

    public function createStageSelection(
        Tenant $tenant,
        VehicleApiSelectionDto $dto,
        ?Lead $lead = null,
        ?Vehicle $vehicle = null,
        ?Quote $quote = null,
    ): StageSelection {
        $stage = new StageSelection();
        $stage->setTenant($tenant);
        $stage->setStageName($dto->stageName ?? $dto->engineName);
        $stage->setExternalStageId($dto->getStageIdAsString());
        $stage->setStageKey($dto->stageName ? mb_strtolower(str_replace(' ', '_', $dto->stageName)) : null);
        $stage->setStockHp($dto->stockHp);
        $stage->setStockNm($dto->stockNm);
        $stage->setTunedHp($dto->tunedHp);
        $stage->setTunedNm($dto->tunedNm);
        $stage->setPowerGainHp($dto->getPowerGain());
        $stage->setTorqueGainNm($dto->getTorqueGain());
        $stage->setPriceNet($dto->priceNet);
        $stage->setPriceGross($dto->priceGross);
        $stage->setCurrency($dto->currency);
        $stage->setRawData($dto->rawStageData ?? $dto->rawEngineDetails);

        if ($lead !== null)    $stage->setLead($lead);
        if ($vehicle !== null) $stage->setVehicle($vehicle);
        if ($quote !== null)   $stage->setQuote($quote);

        return $stage;
    }

    public function createApiVehicleReference(
        Tenant $tenant,
        VehicleApiSelectionDto $dto,
        ?Lead $lead = null,
        ?Vehicle $vehicle = null,
        ?Quote $quote = null,
    ): ApiVehicleReference {
        $ref = new ApiVehicleReference();
        $ref->setTenant($tenant);
        $ref->setSource('tuningfux');
        $ref->setExternalTypeId((string)$dto->typeId);
        $ref->setExternalBrandId((string)$dto->brandId);
        $ref->setExternalSeriesId((string)$dto->seriesId);
        $ref->setExternalModelId((string)$dto->modelId);
        $ref->setExternalEngineId($dto->getEngineIdAsString());
        $ref->setContextKey($dto->contextKey);
        $ref->setPoolKey($dto->poolKey);
        $ref->setRawData($dto->rawEngineDetails);

        if ($lead !== null)    $ref->setLead($lead);
        if ($vehicle !== null) $ref->setVehicle($vehicle);
        if ($quote !== null)   $ref->setQuote($quote);

        return $ref;
    }

    public function logActivity(Tenant $tenant, ?User $user, string $action, string $entityType, string $entityId, array $context = []): void
    {
        $log = new ActivityLog();
        $log->setTenant($tenant);
        $log->setUser($user);
        $log->setAction($action);
        $log->setEntityType($entityType);
        $log->setEntityId($entityId);
        $log->setContext($context);
        $this->em->persist($log);
    }

    public function sendTrackingEvent(Tenant $tenant, string $event, array $meta = []): void
    {
        try {
            $this->apiClient->track($tenant, array_merge([
                'event' => $event,
                'templateVariant' => 'crm',
                'meta' => array_merge(['source' => 'tuningflow-crm'], $meta),
            ], $meta));
        } catch (\Throwable) {
            // Tracking darf CRM-Workflow nicht blockieren
        }
    }

    private function intVal(mixed $value): ?int
    {
        if ($value === null || $value === '') return null;
        $v = (int)$value;
        return $v > 0 ? $v : null;
    }

    private function strVal(mixed $value): ?string
    {
        if ($value === null || $value === '') return null;
        return (string)$value;
    }
}

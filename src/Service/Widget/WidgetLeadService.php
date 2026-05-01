<?php

namespace App\Service\Widget;

use App\Entity\Core\ActivityLog;
use App\Entity\Core\Tenant;
use App\Entity\CRM\Lead;
use App\Entity\VehicleData\ApiVehicleReference;
use App\Entity\VehicleData\StageSelection;
use App\Entity\Widget\WidgetConfig;
use App\Entity\Widget\WidgetSubmission;
use App\Enum\LeadStatus;
use App\Service\VehicleData\VehicleApiClient;
use App\Service\VehicleData\VehicleDataMapperService;
use App\Service\VehicleData\VehicleDataService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

class WidgetLeadService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly VehicleApiClient $apiClient,
        private readonly VehicleDataService $dataService,
        private readonly VehicleDataMapperService $mapper,
    ) {}

    public function createLeadFromWidgetSubmission(
        WidgetConfig $config,
        array $payload,
        Request $request,
    ): Lead {
        $tenant = $config->getTenant();

        $submission = new WidgetSubmission();
        $submission->setTenant($tenant);
        $submission->setWidgetConfig($config);
        $submission->setPayload($payload);
        $submission->setSourceUrl($payload['sourceUrl'] ?? null);
        $submission->setReferrerUrl($payload['referrerUrl'] ?? null);
        $submission->setIpAddress($request->getClientIp());
        $submission->setUserAgent($request->headers->get('User-Agent'));
        $submission->setPrivacyAccepted((bool)($payload['privacyAccepted'] ?? false));
        if ($submission->isPrivacyAccepted()) {
            $submission->setPrivacyAcceptedAt(new \DateTimeImmutable());
        }

        $vehicleSelection = $payload['vehicleSelection'] ?? null;
        $stageSelection   = $payload['stageSelection'] ?? null;
        $submission->setVehicleSelection(is_array($vehicleSelection) ? $vehicleSelection : null);
        $submission->setStageSelection(is_array($stageSelection) ? $stageSelection : null);

        $this->em->persist($submission);

        try {
            $lead = $this->buildLead($tenant, $config, $payload, $vehicleSelection, $stageSelection, $request);

            $this->em->persist($lead);
            $this->em->flush();

            $submission->setLead($lead);
            $submission->setStatus(WidgetSubmission::STATUS_LEAD_CREATED);
            $this->em->flush();

            $this->logActivity($tenant, 'lead.created_from_widget', 'Lead', (string)$lead->getId(), [
                'widget_config_id' => $config->getId(),
                'source_url' => $submission->getSourceUrl(),
            ]);

            if ($config->isTrackingEnabled() && !empty($vehicleSelection['engineId'])) {
                $this->sendTrackingEvent($tenant, 'widget_lead_created', [
                    'engineId' => $vehicleSelection['engineId'],
                    'stageId'  => $stageSelection['id'] ?? null,
                    'leadId'   => (string)$lead->getId(),
                ]);
            }

            return $lead;
        } catch (\Throwable $e) {
            $submission->setStatus(WidgetSubmission::STATUS_FAILED);
            $this->em->flush();
            throw $e;
        }
    }

    private function buildLead(
        Tenant $tenant,
        WidgetConfig $config,
        array $payload,
        ?array $vehicleSelection,
        ?array $stageSelection,
        Request $request,
    ): Lead {
        $lead = new Lead();
        $lead->setTenant($tenant);
        $lead->setStatus(LeadStatus::New);
        $lead->setSource('widget');
        $lead->setSourceDetail($payload['sourceUrl'] ?? null);
        $lead->setReferrerUrl($payload['referrerUrl'] ?? null);

        $lead->setFirstName($payload['firstName'] ?? null);
        $lead->setLastName($payload['lastName'] ?? null);
        $lead->setCompanyName($payload['companyName'] ?? null);
        $lead->setEmail($payload['email'] ?? null);
        $lead->setPhone($payload['phone'] ?? null);
        $lead->setMobile($payload['mobile'] ?? null);

        if (!empty($payload['message'])) {
            $lead->setNotes($payload['message']);
        }

        // Vehicle data from selection
        if (is_array($vehicleSelection)) {
            $v = $vehicleSelection;
            $lead->setVehicleMake($v['brandName'] ?? null);
            $lead->setVehicleModel($v['modelName'] ?? null);
            $lead->setVehicleGeneration($v['seriesName'] ?? null);
            $lead->setVehicleEngine($v['engineName'] ?? null);
            $lead->setVehicleFuelType($v['fuelType'] ?? null);
            $lead->setVehicleGearbox($v['gearboxType'] ?? null);
            if (!empty($v['stockHp']))  $lead->setStockHp((int)$v['stockHp']);
            if (!empty($v['stockNm']))  $lead->setStockNm((int)$v['stockNm']);
            if (!empty($v['tunedHp']))  $lead->setTunedHp((int)$v['tunedHp']);
            if (!empty($v['tunedNm']))  $lead->setTunedNm((int)$v['tunedNm']);
            if (!empty($v['engineId'])) $lead->setApiVehicleId((string)$v['engineId']);
            if (!empty($v['rawEngineDetails'])) $lead->setApiRawData($v['rawEngineDetails']);
        }

        if (is_array($stageSelection)) {
            $lead->setRequestedStage($stageSelection['name'] ?? null);
            if (!empty($stageSelection['tunedHp']) && empty($vehicleSelection['tunedHp'])) {
                $lead->setTunedHp((int)$stageSelection['tunedHp']);
            }
            if (!empty($stageSelection['tunedNm']) && empty($vehicleSelection['tunedNm'])) {
                $lead->setTunedNm((int)$stageSelection['tunedNm']);
            }
        }

        $lead->setRequestedService('chiptuning');

        if ($config->isCollectVin() && !empty($payload['vin'])) {
            $lead->setVehicleVin($payload['vin']);
        }
        if ($config->isCollectLicensePlate() && !empty($payload['licensePlate'])) {
            $lead->setVehicleLicensePlate($payload['licensePlate']);
        }
        if ($config->isCollectMileage() && !empty($payload['mileage'])) {
            $lead->setVehicleMileage((int)$payload['mileage']);
        }

        // API reference
        if (is_array($vehicleSelection) && !empty($vehicleSelection['engineId'])) {
            $ref = new ApiVehicleReference();
            $ref->setTenant($tenant);
            $ref->setLead($lead);
            $ref->setSource('widget');
            $ref->setExternalTypeId((string)($vehicleSelection['typeId'] ?? ''));
            $ref->setExternalBrandId((string)($vehicleSelection['brandId'] ?? ''));
            $ref->setExternalSeriesId((string)($vehicleSelection['seriesId'] ?? ''));
            $ref->setExternalModelId((string)($vehicleSelection['modelId'] ?? ''));
            $ref->setExternalEngineId((string)($vehicleSelection['engineId'] ?? ''));
            $ref->setRawData($vehicleSelection['rawEngineDetails'] ?? null);
            $this->em->persist($ref);
        }

        if (is_array($stageSelection) && !empty($stageSelection['id'])) {
            $stage = new StageSelection();
            $stage->setTenant($tenant);
            $stage->setLead($lead);
            $stage->setStageKey('widget');
            $stage->setExternalStageId((string)$stageSelection['id']);
            $stage->setStageName($stageSelection['name'] ?? '');
            if (!empty($stageSelection['tunedHp'])) $stage->setTunedHp((int)$stageSelection['tunedHp']);
            if (!empty($stageSelection['tunedNm'])) $stage->setTunedNm((int)$stageSelection['tunedNm']);
            if (!empty($stageSelection['priceNet'])) $stage->setPriceNet($stageSelection['priceNet']);
            $stage->setRawData($stageSelection);
            $this->em->persist($stage);
        }

        return $lead;
    }

    private function logActivity(Tenant $tenant, string $action, string $entityType, string $entityId, array $context = []): void
    {
        try {
            $log = new ActivityLog();
            $log->setTenant($tenant);
            $log->setAction($action);
            $log->setEntityType($entityType);
            $log->setEntityId($entityId);
            $log->setContext($context);
            $this->em->persist($log);
        } catch (\Throwable) {}
    }

    private function sendTrackingEvent(Tenant $tenant, string $event, array $payload = []): void
    {
        try {
            $this->apiClient->track($tenant, array_merge(['event' => $event, 'source' => 'widget'], $payload));
        } catch (\Throwable) {}
    }
}

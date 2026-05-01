<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\CRM\Customer;
use App\Entity\CRM\Lead;
use App\Entity\CRM\Quote;
use App\Entity\CRM\Vehicle;
use App\Entity\VehicleData\ApiVehicleReference;
use App\Enum\LeadStatus;
use App\Service\Demo\DemoModeService;
use App\Service\Tenant\TenantContext;
use App\Service\VehicleData\VehicleApiClient;
use App\Service\VehicleData\VehicleDataMapperService;
use App\Service\VehicleData\VehicleDataService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_TENANT_USER')]
class VehicleDataSearchController extends AbstractController
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly VehicleApiClient $apiClient,
        private readonly VehicleDataService $dataService,
        private readonly VehicleDataMapperService $mapper,
        private readonly DemoModeService $demoModeService,
        private readonly EntityManagerInterface $em,
    ) {}

    // ─── SEARCH ───────────────────────────────────────────────────────────────

    public function search(Request $request): Response
    {
        $tenant = $this->tenantContext->requireTenant();
        $initialTypes = [];
        $initialError = null;

        try {
            $raw = $this->apiClient->getTypes($tenant);
            $items = $raw['data'] ?? $raw;
            if (is_array($items)) {
                foreach ($items as $item) {
                    if (is_array($item)) {
                        $initialTypes[] = $this->dataService->normalizeType($item);
                    }
                }
            }
        } catch (\Throwable $e) {
            $initialError = $e->getMessage();
        }

        return $this->render('admin/tenant/vehicle_data/search.html.twig', [
            'tenant'       => $tenant,
            'initialTypes' => $initialTypes,
            'initialError' => $initialError,
            'target'       => $request->query->get('target'),
            'targetId'     => $request->query->get('targetId'),
            'demoVehicleQuickPickEnabled' => $this->demoModeService->isEnabled('vehicle_api_quick_pick'),
            'demoVehicleQuickPicks' => $this->demoModeService->getVehicleApiQuickPicks(),
        ]);
    }

    // ─── ENGINE DETAILS ───────────────────────────────────────────────────────

    public function engineDetails(string $engineId, Request $request): Response
    {
        $tenant  = $this->tenantContext->requireTenant();
        $stageId = $request->query->get('stageId');
        $raw     = $this->apiClient->getEngineDetails($tenant, $engineId, $stageId ? (int)$stageId : null);
        $details = $this->dataService->normalizeEngineDetails($raw['data'] ?? $raw);

        return $this->render('admin/tenant/vehicle_data/engine_details.html.twig', [
            'engineId'  => $engineId,
            'details'   => $details,
            'target'    => $request->query->get('target'),
            'targetId'  => $request->query->get('targetId'),
            'typeId'    => $request->query->get('typeId', ''),
            'typeName'  => $request->query->get('typeName', ''),
            'brandId'   => $request->query->get('brandId', ''),
            'brandName' => $request->query->get('brandName', ''),
            'seriesId'  => $request->query->get('seriesId', ''),
            'seriesName'=> $request->query->get('seriesName', ''),
            'modelId'   => $request->query->get('modelId', ''),
            'modelName' => $request->query->get('modelName', ''),
        ]);
    }

    // ─── CREATE LEAD ──────────────────────────────────────────────────────────

    public function createLeadForm(string $engineId, Request $request): Response
    {
        $tenant = $this->tenantContext->requireTenant();
        [$dto, $err] = $this->buildDto($tenant, $engineId, $request);
        if ($err) { $this->addFlash('danger', $err); return $this->redirectToRoute('tenant_admin__vehicle_data_search'); }

        return $this->render('admin/tenant/vehicle_data/create_lead.html.twig', ['dto' => $dto, 'errors' => []]);
    }

    public function createLead(string $engineId, Request $request): Response
    {
        $tenant = $this->tenantContext->requireTenant();
        $user   = $this->getUser();

        [$dto, $err] = $this->buildDto($tenant, $engineId, $request);
        if ($err) { $this->addFlash('danger', $err); return $this->redirectToRoute('tenant_admin__vehicle_data_search'); }

        $errors = $this->validateLeadInput($request);
        if (!empty($errors)) {
            return $this->render('admin/tenant/vehicle_data/create_lead.html.twig', ['dto' => $dto, 'errors' => $errors]);
        }

        $lead = new Lead();
        $lead->setTenant($tenant);
        $lead->setStatus(LeadStatus::New);
        $lead->setSource($request->request->get('source', 'vehicle_api'));
        $lead->setFirstName($request->request->get('firstName', ''));
        $lead->setLastName($request->request->get('lastName', ''));
        $lead->setCompanyName($request->request->get('companyName') ?: null);
        $lead->setEmail($request->request->get('email') ?: null);
        $lead->setPhone($request->request->get('phone') ?: null);
        $lead->setRequestedService($request->request->get('requestedService') ?: null);
        $budget = $request->request->get('budget');
        if ($budget !== null && $budget !== '') {
            $lead->setBudget((string)((int)((float)$budget * 100)));
        }

        $this->mapper->applyToLead($lead, $dto);
        $this->em->persist($lead);

        if ($dto->hasStage()) {
            $this->em->persist($this->mapper->createStageSelection($tenant, $dto, $lead));
        }
        $this->em->persist($this->mapper->createApiVehicleReference($tenant, $dto, $lead));

        $this->mapper->logActivity($tenant, $user, 'lead.created_from_vehicle_api', 'Lead', (string)$lead->getId(), [
            'engine_id' => $dto->getEngineIdAsString(), 'brand' => $dto->brandName, 'model' => $dto->modelName,
        ]);
        $this->em->flush();

        $this->mapper->sendTrackingEvent($tenant, 'lead_created_from_api', [
            'engineId' => $dto->engineId, 'stageId' => $dto->stageId, 'leadId' => (string)$lead->getId(),
        ]);

        $this->addFlash('success', 'Lead wurde aus Fahrzeugdaten-Auswahl erstellt.');
        return $this->redirectToRoute('tenant_admin__lead_detail', ['entityId' => $lead->getId()]);
    }

    // ─── CREATE VEHICLE ───────────────────────────────────────────────────────

    public function createVehicleForm(string $engineId, Request $request): Response
    {
        $tenant    = $this->tenantContext->requireTenant();
        $customers = $this->em->getRepository(Customer::class)->findBy(['tenant' => $tenant], ['lastName' => 'ASC']);
        [$dto, $err] = $this->buildDto($tenant, $engineId, $request);
        if ($err) { $this->addFlash('danger', $err); return $this->redirectToRoute('tenant_admin__vehicle_data_search'); }

        return $this->render('admin/tenant/vehicle_data/create_vehicle.html.twig', [
            'dto' => $dto, 'customers' => $customers, 'errors' => [],
        ]);
    }

    public function createVehicle(string $engineId, Request $request): Response
    {
        $tenant    = $this->tenantContext->requireTenant();
        $user      = $this->getUser();
        $customers = $this->em->getRepository(Customer::class)->findBy(['tenant' => $tenant], ['lastName' => 'ASC']);

        [$dto, $err] = $this->buildDto($tenant, $engineId, $request);
        if ($err) { $this->addFlash('danger', $err); return $this->redirectToRoute('tenant_admin__vehicle_data_search'); }

        $customer = $this->em->getRepository(Customer::class)->findOneBy([
            'id' => $request->request->get('customerId'), 'tenant' => $tenant,
        ]);
        $errors = [];
        if (!$customer) $errors['customerId'] = 'Bitte einen Kunden auswählen.';
        if (!empty($errors)) {
            return $this->render('admin/tenant/vehicle_data/create_vehicle.html.twig', [
                'dto' => $dto, 'customers' => $customers, 'errors' => $errors,
            ]);
        }

        $vehicle = $this->mapper->createVehicleFromSelection($customer, $dto, $tenant);
        if ($lp = $request->request->get('licensePlate')) $vehicle->setLicensePlate($lp);
        if ($vin = $request->request->get('vin'))          $vehicle->setVin($vin);
        if ($km  = $request->request->get('mileage'))      $vehicle->setMileage((int)$km);
        if ($yr  = $request->request->get('year'))         $vehicle->setYear((int)$yr);
        if ($n   = $request->request->get('notes'))        $vehicle->setNotes($n);

        $this->em->persist($vehicle);
        if ($dto->hasStage()) $this->em->persist($this->mapper->createStageSelection($tenant, $dto, null, $vehicle));
        $this->em->persist($this->mapper->createApiVehicleReference($tenant, $dto, null, $vehicle));

        $this->mapper->logActivity($tenant, $user, 'vehicle.created_from_vehicle_api', 'Vehicle', (string)$vehicle->getId(), [
            'engine_id' => $dto->getEngineIdAsString(), 'brand' => $dto->brandName, 'model' => $dto->modelName,
        ]);
        $this->em->flush();

        $this->mapper->sendTrackingEvent($tenant, 'vehicle_created_from_api', [
            'engineId' => $dto->engineId, 'vehicleId' => (string)$vehicle->getId(),
        ]);

        $this->addFlash('success', 'Fahrzeugakte wurde aus Fahrzeugdaten-Auswahl erstellt.');
        return $this->redirectToRoute('tenant_admin__vehicle_detail', ['entityId' => $vehicle->getId()]);
    }

    // ─── APPLY TO VEHICLE ─────────────────────────────────────────────────────

    public function applyToVehicleForm(string $vehicleId, string $engineId, Request $request): Response
    {
        $tenant  = $this->tenantContext->requireTenant();
        $vehicle = $this->requireVehicle($vehicleId, $tenant);
        if (!$vehicle) { $this->addFlash('danger', 'Fahrzeug nicht gefunden.'); return $this->redirectToRoute('tenant_admin__vehicle_index'); }

        [$dto, $err] = $this->buildDto($tenant, $engineId, $request);
        if ($err) { $this->addFlash('danger', $err); return $this->redirectToRoute('tenant_admin__vehicle_detail', ['entityId' => $vehicleId]); }

        return $this->render('admin/tenant/vehicle_data/apply_to_vehicle.html.twig', [
            'vehicle' => $vehicle, 'dto' => $dto,
        ]);
    }

    public function applyToVehicle(string $vehicleId, string $engineId, Request $request): Response
    {
        $tenant  = $this->tenantContext->requireTenant();
        $vehicle = $this->requireVehicle($vehicleId, $tenant);
        $user    = $this->getUser();

        if (!$vehicle) { $this->addFlash('danger', 'Fahrzeug nicht gefunden.'); return $this->redirectToRoute('tenant_admin__vehicle_index'); }

        [$dto, $err] = $this->buildDto($tenant, $engineId, $request);
        if ($err) { $this->addFlash('danger', $err); return $this->redirectToRoute('tenant_admin__vehicle_detail', ['entityId' => $vehicleId]); }

        $mode = $request->request->get('mode', 'fill_missing');
        $this->mapper->applyToVehicle($vehicle, $dto, $mode);

        $ref = $this->em->getRepository(ApiVehicleReference::class)->findOneBy(['vehicle' => $vehicle, 'tenant' => $tenant]);
        if ($ref === null) {
            $ref = $this->mapper->createApiVehicleReference($tenant, $dto, null, $vehicle);
            $this->em->persist($ref);
        } else {
            $ref->setExternalEngineId($dto->getEngineIdAsString());
            $ref->setRawData($dto->rawEngineDetails);
        }

        if ($dto->hasStage()) $this->em->persist($this->mapper->createStageSelection($tenant, $dto, null, $vehicle));

        $this->mapper->logActivity($tenant, $user, 'vehicle.updated_from_vehicle_api', 'Vehicle', (string)$vehicle->getId(), [
            'mode' => $mode, 'engine_id' => $dto->getEngineIdAsString(),
        ]);
        $this->em->flush();

        $this->mapper->sendTrackingEvent($tenant, 'vehicle_updated_from_api', [
            'engineId' => $dto->engineId, 'vehicleId' => (string)$vehicle->getId(), 'mode' => $mode,
        ]);

        $this->addFlash('success', 'Fahrzeugdaten wurden übernommen.');
        return $this->redirectToRoute('tenant_admin__vehicle_detail', ['entityId' => $vehicleId]);
    }

    // ─── ADD STAGE TO QUOTE ───────────────────────────────────────────────────

    public function addStageToQuoteForm(string $quoteId, string $engineId, Request $request): Response
    {
        $tenant = $this->tenantContext->requireTenant();
        $quote  = $this->requireQuote($quoteId, $tenant);
        if (!$quote) { $this->addFlash('danger', 'Angebot nicht gefunden.'); return $this->redirectToRoute('tenant_admin__quote_index'); }

        [$dto, $err] = $this->buildDto($tenant, $engineId, $request);
        if ($err) { $this->addFlash('danger', $err); return $this->redirectToRoute('tenant_admin__quote_detail', ['entityId' => $quoteId]); }

        return $this->render('admin/tenant/vehicle_data/add_stage_to_quote.html.twig', [
            'quote' => $quote, 'dto' => $dto, 'priceError' => null,
        ]);
    }

    public function addStageToQuote(string $quoteId, string $engineId, Request $request): Response
    {
        $tenant = $this->tenantContext->requireTenant();
        $quote  = $this->requireQuote($quoteId, $tenant);
        $user   = $this->getUser();

        if (!$quote) { $this->addFlash('danger', 'Angebot nicht gefunden.'); return $this->redirectToRoute('tenant_admin__quote_index'); }

        [$dto, $err] = $this->buildDto($tenant, $engineId, $request);
        if ($err) { $this->addFlash('danger', $err); return $this->redirectToRoute('tenant_admin__quote_detail', ['entityId' => $quoteId]); }

        $manualPrice = $request->request->get('priceNet') ?: null;
        if (!$dto->hasPricing() && !$manualPrice) {
            return $this->render('admin/tenant/vehicle_data/add_stage_to_quote.html.twig', [
                'quote'      => $quote,
                'dto'        => $dto,
                'priceError' => 'Bitte einen Preis eingeben — die API liefert für diese Stage keinen Preis.',
            ]);
        }

        $item = $this->mapper->createQuoteItemFromSelection($quote, $dto, $manualPrice);
        $quote->addItem($item);
        $quote->recalculateTotals();

        $this->em->persist($this->mapper->createStageSelection($tenant, $dto, null, $quote->getVehicle(), $quote));
        $this->em->persist($this->mapper->createApiVehicleReference($tenant, $dto, null, $quote->getVehicle(), $quote));

        $this->mapper->logActivity($tenant, $user, 'quote_item.created_from_vehicle_api', 'Quote', (string)$quote->getId(), [
            'engine_id' => $dto->getEngineIdAsString(), 'stage' => $dto->stageName,
        ]);
        $this->em->flush();

        $this->mapper->sendTrackingEvent($tenant, 'quote_item_created_from_api', [
            'engineId' => $dto->engineId, 'stageId' => $dto->stageId, 'quoteId' => (string)$quote->getId(),
        ]);

        $this->addFlash('success', 'Stage-Position wurde dem Angebot hinzugefügt.');
        return $this->redirectToRoute('tenant_admin__quote_detail', ['entityId' => $quoteId]);
    }

    // ─── HELPERS ─────────────────────────────────────────────────────────────

    private function buildDto($tenant, string $engineId, Request $request): array
    {
        try {
            $stageId = $request->request->get('stageId') ?? $request->query->get('stageId');
            $raw     = $this->apiClient->getEngineDetails($tenant, $engineId, $stageId ? (int)$stageId : null);
            $details = $this->dataService->normalizeEngineDetails($raw['data'] ?? $raw);

            $rawStage = null;
            if ($stageId && !empty($details['stages'])) {
                foreach ($details['stages'] as $s) {
                    if ((string)($s['id'] ?? '') === (string)$stageId) { $rawStage = $s; break; }
                }
                if ($rawStage === null) $rawStage = $details['stages'][0] ?? null;
            }

            $ctx = fn(string $k, mixed $d = '') => $request->request->get($k) ?? $request->query->get($k, $d);
            $context = [
                'typeId' => $ctx('typeId', 0), 'typeName' => $ctx('typeName'),
                'brandId' => $ctx('brandId', 0), 'brandName' => $ctx('brandName'),
                'seriesId' => $ctx('seriesId', 0), 'seriesName' => $ctx('seriesName'),
                'modelId' => $ctx('modelId', 0), 'modelName' => $ctx('modelName'),
            ];

            return [$this->mapper->createSelectionDtoFromEngineDetails($details, $rawStage, $context), null];
        } catch (\Throwable $e) {
            return [null, 'Fahrzeugdaten konnten nicht geladen werden: ' . $e->getMessage()];
        }
    }

    private function validateLeadInput(Request $request): array
    {
        $errors = [];
        if (!trim($request->request->get('firstName', '')) && !trim($request->request->get('lastName', '')) && !trim($request->request->get('companyName', ''))) {
            $errors['name'] = 'Bitte Namen oder Firmennamen eingeben.';
        }
        if (!trim($request->request->get('email', '')) && !trim($request->request->get('phone', ''))) {
            $errors['contact'] = 'Bitte E-Mail oder Telefon angeben.';
        }
        return $errors;
    }

    private function requireVehicle(string $id, $tenant): ?Vehicle
    {
        return $this->em->getRepository(Vehicle::class)->findOneBy(['id' => $id, 'tenant' => $tenant]);
    }

    private function requireQuote(string $id, $tenant): ?Quote
    {
        return $this->em->getRepository(Quote::class)->findOneBy(['id' => $id, 'tenant' => $tenant]);
    }
}

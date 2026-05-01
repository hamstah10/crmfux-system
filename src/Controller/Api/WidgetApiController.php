<?php

namespace App\Controller\Api;

use App\Entity\Widget\WidgetSubmission;
use App\Entity\CRM\Vehicle;
use App\Repository\TenantRepository;
use App\Service\Catalog\CatalogService;
use App\Service\VehicleData\VehicleApiClient;
use App\Service\VehicleData\VehicleDataService;
use App\Service\Widget\WidgetConfigService;
use App\Service\Widget\WidgetLeadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/widget/{tenantSlug}')]
class WidgetApiController extends AbstractController
{
    public function __construct(
        private readonly TenantRepository $tenantRepo,
        private readonly WidgetConfigService $configService,
        private readonly VehicleApiClient $apiClient,
        private readonly VehicleDataService $dataService,
        private readonly CatalogService $catalogService,
        private readonly WidgetLeadService $leadService,
        private readonly EntityManagerInterface $em,
    ) {}

    #[Route('/config', name: 'api_widget_config', methods: ['GET'])]
    public function config(string $tenantSlug, Request $request): JsonResponse
    {
        return $this->withWidgetConfig($tenantSlug, $request, function ($config) {
            return $this->json(['data' => $this->configService->getPublicConfig($config)]);
        });
    }

    #[Route('/vehicle-data/types', name: 'api_widget_types', methods: ['GET'])]
    public function types(string $tenantSlug, Request $request): JsonResponse
    {
        return $this->withWidget($tenantSlug, $request, function ($tenant) {
            $raw   = $this->apiClient->getTypes($tenant);
            $items = $raw['data'] ?? $raw;
            return $this->json(['data' => array_map(fn($i) => $this->dataService->normalizeType($i), is_array($items) ? $items : [])]);
        });
    }

    #[Route('/vehicle-data/brands/{typeId}', name: 'api_widget_brands', methods: ['GET'])]
    public function brands(string $tenantSlug, string $typeId, Request $request): JsonResponse
    {
        return $this->withWidget($tenantSlug, $request, function ($tenant) use ($typeId) {
            $raw   = $this->apiClient->getBrands($tenant, $typeId);
            $items = $raw['data'] ?? $raw;
            return $this->json(['data' => array_map(fn($i) => $this->dataService->normalizeBrand($i), is_array($items) ? $items : [])]);
        });
    }

    #[Route('/vehicle-data/series/{brandId}', name: 'api_widget_series', methods: ['GET'])]
    public function series(string $tenantSlug, string $brandId, Request $request): JsonResponse
    {
        return $this->withWidget($tenantSlug, $request, function ($tenant) use ($brandId) {
            $raw   = $this->apiClient->getSeries($tenant, $brandId);
            $items = $raw['data'] ?? $raw;
            return $this->json(['data' => array_map(fn($i) => $this->dataService->normalizeSeries($i), is_array($items) ? $items : [])]);
        });
    }

    #[Route('/vehicle-data/models/{seriesId}', name: 'api_widget_models', methods: ['GET'])]
    public function models(string $tenantSlug, string $seriesId, Request $request): JsonResponse
    {
        return $this->withWidget($tenantSlug, $request, function ($tenant) use ($seriesId) {
            $raw   = $this->apiClient->getModels($tenant, $seriesId);
            $items = $raw['data'] ?? $raw;
            return $this->json(['data' => array_map(fn($i) => $this->dataService->normalizeModel($i), is_array($items) ? $items : [])]);
        });
    }

    #[Route('/vehicle-data/engines/{modelId}', name: 'api_widget_engines', methods: ['GET'])]
    public function engines(string $tenantSlug, string $modelId, Request $request): JsonResponse
    {
        return $this->withWidget($tenantSlug, $request, function ($tenant) use ($modelId) {
            $raw   = $this->apiClient->getEngines($tenant, $modelId);
            $items = $raw['data'] ?? $raw;
            return $this->json(['data' => array_map(fn($i) => $this->dataService->normalizeEngine($i), is_array($items) ? $items : [])]);
        });
    }

    #[Route('/vehicle-data/engine-details/{engineId}', name: 'api_widget_engine_details', methods: ['GET'])]
    public function engineDetails(string $tenantSlug, string $engineId, Request $request): JsonResponse
    {
        return $this->withWidget($tenantSlug, $request, function ($tenant) use ($engineId, $request) {
            $raw  = $this->apiClient->getEngineDetails($tenant, $engineId, $request->query->getInt('stageId') ?: null);
            return $this->json(['data' => $this->dataService->normalizeEngineDetails($raw['data'] ?? $raw)]);
        });
    }

    #[Route('/catalog/items', name: 'api_widget_catalog_items', methods: ['GET'])]
    public function catalogItems(string $tenantSlug, Request $request): JsonResponse
    {
        return $this->withWidget($tenantSlug, $request, function ($tenant) use ($request) {
            $vehicle = null;
            $vehicleId = (string) $request->query->get('vehicleId', '');
            if ($vehicleId !== '') {
                $candidate = $this->em->getRepository(Vehicle::class)->find($vehicleId);
                if ($candidate instanceof Vehicle && $candidate->getTenant()?->getId()->toRfc4122() === $tenant->getId()->toRfc4122()) {
                    $vehicle = $candidate;
                }
            }

            $items = $this->catalogService->getWidgetVisibleItemsForTenant($tenant, $vehicle);
            $data = array_map(static function ($item) {
                return [
                    'id' => $item->getId(),
                    'itemNumber' => $item->getItemNumber(),
                    'sku' => $item->getSku(),
                    'name' => $item->getName(),
                    'type' => $item->getType(),
                    'shortDescription' => $item->getShortDescription(),
                    'priceNet' => $item->getActivePriceNet(),
                    'taxRate' => $item->getTaxRate(),
                    'priceGross' => number_format($item->getPriceGross(), 2, '.', ''),
                    'currency' => $item->getCurrency(),
                    'requiresVehicle' => $item->isRequiresVehicle(),
                    'isBookable' => $item->isBookable(),
                    'mainImage' => $item->getMainImage(),
                ];
            }, $items);

            return $this->json(['data' => $data]);
        });
    }

    #[Route('/lead', name: 'api_widget_lead', methods: ['POST'])]
    public function lead(string $tenantSlug, Request $request): JsonResponse
    {
        return $this->withWidgetConfig($tenantSlug, $request, function ($config) use ($request) {
            $payload = json_decode($request->getContent(), true);
            if (!is_array($payload)) {
                return $this->json(['error' => true, 'message' => 'Ungültige Anfrage.'], 400);
            }

            // Honeypot
            if (!empty($payload['website'])) {
                return $this->json(['success' => true, 'message' => 'Anfrage wurde verarbeitet.']);
            }

            // Minimum time check (3 seconds)
            $formTime = (int)($payload['_formTime'] ?? 0);
            if ($formTime > 0 && (time() - $formTime) < 3) {
                return $this->json(['error' => true, 'message' => 'Bitte warten Sie einen Moment.'], 429);
            }

            // Rate limit: max 5 submissions per IP per hour
            $ip    = $request->getClientIp() ?? 'unknown';
            $since = new \DateTimeImmutable('-1 hour');
            $count = $this->em->createQueryBuilder()
                ->select('COUNT(s.id)')
                ->from(WidgetSubmission::class, 's')
                ->andWhere('s.ipAddress = :ip')
                ->andWhere('s.createdAt >= :since')
                ->setParameter('ip', $ip)
                ->setParameter('since', $since)
                ->getQuery()->getSingleScalarResult();

            if ((int)$count >= 5) {
                return $this->json(['error' => true, 'message' => 'Zu viele Anfragen. Bitte versuchen Sie es später erneut.'], 429);
            }

            // Validate required contact fields
            $firstName = trim($payload['firstName'] ?? '');
            $lastName  = trim($payload['lastName'] ?? '');
            $company   = trim($payload['companyName'] ?? '');
            if (empty($firstName) && empty($lastName) && empty($company)) {
                return $this->json(['error' => true, 'message' => 'Bitte Namen oder Firmennamen angeben.'], 422);
            }

            $email = trim($payload['email'] ?? '');
            $phone = trim($payload['phone'] ?? '');
            if (($config->isRequireEmail() && empty($email)) || ($config->isRequirePhone() && empty($phone))) {
                $missing = $config->isRequireEmail() ? 'E-Mail' : 'Telefon';
                return $this->json(['error' => true, 'message' => "$missing ist erforderlich."], 422);
            }

            if (empty($email) && empty($phone)) {
                return $this->json(['error' => true, 'message' => 'Bitte E-Mail oder Telefonnummer angeben.'], 422);
            }

            if ($config->isRequirePrivacyConsent() && empty($payload['privacyAccepted'])) {
                return $this->json(['error' => true, 'message' => 'Bitte Datenschutzbestimmungen akzeptieren.'], 422);
            }

            $lead = $this->leadService->createLeadFromWidgetSubmission($config, $payload, $request);

            return $this->json(['success' => true, 'leadId' => (string)$lead->getId()]);
        });
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function withWidget(string $tenantSlug, Request $request, callable $callback): JsonResponse
    {
        $tenant = $this->tenantRepo->findActiveBySlug($tenantSlug);
        if (!$tenant) {
            return $this->json(['error' => true, 'message' => 'Widget nicht verfügbar.'], 404);
        }

        $config = $this->configService->getActiveConfigForTenant($tenant);
        if (!$config) {
            return $this->json(['error' => true, 'message' => 'Widget ist nicht aktiv.'], 403);
        }

        $origin = $request->headers->get('Origin') ?? $request->headers->get('Referer');
        if (!$this->configService->isDomainAllowed($config, $origin)) {
            return $this->json(['error' => true, 'message' => 'Widget ist für diese Domain nicht freigeschaltet.'], 403);
        }

        try {
            return $callback($tenant);
        } catch (\Throwable $e) {
            return $this->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    private function withWidgetConfig(string $tenantSlug, Request $request, callable $callback): JsonResponse
    {
        $tenant = $this->tenantRepo->findActiveBySlug($tenantSlug);
        if (!$tenant) {
            return $this->json(['error' => true, 'message' => 'Widget nicht verfügbar.'], 404);
        }

        $config = $this->configService->getActiveConfigForTenant($tenant);
        if (!$config) {
            return $this->json(['error' => true, 'message' => 'Widget ist nicht aktiv.'], 403);
        }

        $origin = $request->headers->get('Origin') ?? $request->headers->get('Referer');
        if (!$this->configService->isDomainAllowed($config, $origin)) {
            return $this->json(['error' => true, 'message' => 'Widget ist für diese Domain nicht freigeschaltet.'], 403);
        }

        try {
            return $callback($config);
        } catch (\Throwable $e) {
            return $this->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }
}

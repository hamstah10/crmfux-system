<?php

namespace App\Controller\Api;

use App\Service\Tenant\TenantContext;
use App\Service\VehicleData\VehicleApiClient;
use App\Service\VehicleData\VehicleDataService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_TENANT_USER')]
#[Route('/api/vehicle-data')]
class VehicleDataApiController extends AbstractController
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly VehicleApiClient $client,
        private readonly VehicleDataService $dataService,
    ) {
    }

    #[Route('/overview', name: 'api_vehicle_data_overview', methods: ['GET'])]
    public function overview(): JsonResponse
    {
        return $this->safeResponse(fn() => $this->client->getOverview($this->tenantContext->requireTenant()));
    }

    #[Route('/types', name: 'api_vehicle_data_types', methods: ['GET'])]
    public function types(): JsonResponse
    {
        return $this->safeResponse(function () {
            $tenant = $this->tenantContext->requireTenant();
            $raw = $this->client->getTypes($tenant);
            $items = $raw['data'] ?? $raw;

            return [
                'data' => array_map(fn(array $item) => $this->dataService->normalizeType($item), is_array($items) ? $items : []),
            ];
        });
    }

    #[Route('/brands/{typeId}', name: 'api_vehicle_data_brands', methods: ['GET'])]
    public function brands(string $typeId): JsonResponse
    {
        return $this->safeResponse(function () use ($typeId) {
            $raw = $this->client->getBrands($this->tenantContext->requireTenant(), $typeId);
            $items = $raw['data'] ?? $raw;
            return ['data' => array_map(fn(array $item) => $this->dataService->normalizeBrand($item), is_array($items) ? $items : [])];
        });
    }

    #[Route('/series/{brandId}', name: 'api_vehicle_data_series', methods: ['GET'])]
    public function series(string $brandId): JsonResponse
    {
        return $this->safeResponse(function () use ($brandId) {
            $raw = $this->client->getSeries($this->tenantContext->requireTenant(), $brandId);
            $items = $raw['data'] ?? $raw;
            return ['data' => array_map(fn(array $item) => $this->dataService->normalizeSeries($item), is_array($items) ? $items : [])];
        });
    }

    #[Route('/models/{seriesId}', name: 'api_vehicle_data_models', methods: ['GET'])]
    public function models(string $seriesId): JsonResponse
    {
        return $this->safeResponse(function () use ($seriesId) {
            $raw = $this->client->getModels($this->tenantContext->requireTenant(), $seriesId);
            $items = $raw['data'] ?? $raw;
            return ['data' => array_map(fn(array $item) => $this->dataService->normalizeModel($item), is_array($items) ? $items : [])];
        });
    }

    #[Route('/engines/{modelId}', name: 'api_vehicle_data_engines', methods: ['GET'])]
    public function engines(string $modelId): JsonResponse
    {
        return $this->safeResponse(function () use ($modelId) {
            $raw = $this->client->getEngines($this->tenantContext->requireTenant(), $modelId);
            $items = $raw['data'] ?? $raw;
            return ['data' => array_map(fn(array $item) => $this->dataService->normalizeEngine($item), is_array($items) ? $items : [])];
        });
    }

    #[Route('/engine-details/{engineId}', name: 'api_vehicle_data_engine_details', methods: ['GET'])]
    public function engineDetails(string $engineId, Request $request): JsonResponse
    {
        return $this->safeResponse(function () use ($engineId, $request) {
            $raw = $this->client->getEngineDetails(
                $this->tenantContext->requireTenant(),
                $engineId,
                $request->query->getInt('stageId') ?: null,
                $request->query->get('templateVariant')
            );

            return ['data' => $this->dataService->normalizeEngineDetails($raw['data'] ?? $raw)];
        });
    }

    #[Route('/track', name: 'api_vehicle_data_track', methods: ['POST'])]
    public function track(Request $request): JsonResponse
    {
        return $this->safeResponse(function () use ($request) {
            $payload = json_decode($request->getContent(), true);
            if (!is_array($payload)) {
                $payload = [];
            }

            $result = $this->client->track($this->tenantContext->requireTenant(), $payload);
            return ['data' => $result];
        });
    }

    private function safeResponse(callable $callback): JsonResponse
    {
        try {
            return $this->json($callback());
        } catch (\Throwable $e) {
            return $this->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}

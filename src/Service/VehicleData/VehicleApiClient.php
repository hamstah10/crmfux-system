<?php

namespace App\Service\VehicleData;

use App\Entity\Core\Tenant;
use App\Entity\VehicleData\VehicleApiConnection;
use App\Service\Tenant\TenantModuleChecker;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class VehicleApiClient
{
    private const API_PREFIX = '/api/fahrzeugdatenbank';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly EntityManagerInterface $em,
        private readonly VehicleApiCryptoService $cryptoService,
        private readonly VehicleApiCacheService $cacheService,
        private readonly TenantModuleChecker $moduleChecker,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function getOverview(Tenant $tenant): array
    {
        return $this->request($tenant, 'GET', self::API_PREFIX);
    }

    public function getTypes(Tenant $tenant): array
    {
        return $this->requestCached($tenant, 'types', 'GET', self::API_PREFIX . '/types');
    }

    public function getBrands(Tenant $tenant, int|string $typeId): array
    {
        return $this->requestCached($tenant, 'brands/' . $typeId, 'GET', self::API_PREFIX . '/brands/' . $typeId);
    }

    public function getSeries(Tenant $tenant, int|string $brandId): array
    {
        return $this->requestCached($tenant, 'series/' . $brandId, 'GET', self::API_PREFIX . '/series/' . $brandId);
    }

    public function getModels(Tenant $tenant, int|string $seriesId): array
    {
        return $this->requestCached($tenant, 'models/' . $seriesId, 'GET', self::API_PREFIX . '/models/' . $seriesId);
    }

    public function getEngines(Tenant $tenant, int|string $modelId): array
    {
        return $this->requestCached($tenant, 'engines/' . $modelId, 'GET', self::API_PREFIX . '/engines/' . $modelId);
    }

    public function getEngineDetails(Tenant $tenant, int|string $engineId, ?int $stageId = null, ?string $templateVariant = null): array
    {
        $query = array_filter([
            'stageId' => $stageId,
            'templateVariant' => $templateVariant,
        ], static fn($v) => $v !== null && $v !== '');

        return $this->requestCached($tenant, 'engine-details/' . $engineId, 'GET', self::API_PREFIX . '/engine-details/' . $engineId, $query);
    }

    public function track(Tenant $tenant, array $payload): array
    {
        return $this->request($tenant, 'POST', self::API_PREFIX . '/track', $payload);
    }

    public function testConnection(Tenant $tenant): bool
    {
        try {
            $response = $this->getTypes($tenant);
            return isset($response['data']) || is_array($response);
        } catch (\Throwable) {
            return false;
        }
    }

    private function requestCached(Tenant $tenant, string $cacheEndpoint, string $method, string $uri, array $query = []): array
    {
        $cached = $this->cacheService->get($tenant, $cacheEndpoint, $query);
        if ($cached !== null) {
            return $cached;
        }

        $response = $this->request($tenant, $method, $uri, null, $query);
        $this->cacheService->put($tenant, $cacheEndpoint, $query, $response);

        return $response;
    }

    private function request(Tenant $tenant, string $method, string $uri, ?array $payload = null, array $query = []): array
    {
        if (!$this->moduleChecker->hasModule($tenant, 'vehicle_api')) {
            throw new \RuntimeException('Das Modul vehicle_api ist für diesen Mandanten nicht aktiviert.');
        }

        $connection = $this->getConnection($tenant);
        $token = $connection->getApiTokenEncrypted() ? $this->cryptoService->decrypt($connection->getApiTokenEncrypted()) : null;

        if ($token === null || $token === '' || $connection->getTokenId() === null || $connection->getTokenId() === '') {
            $this->markError($connection, 'API-Verbindung ist unvollständig konfiguriert (Token oder Token-ID fehlt).');
            throw new \RuntimeException('API-Verbindung ist unvollständig konfiguriert.');
        }

        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'X-Token-Id' => $connection->getTokenId(),
            'Accept' => 'application/json',
        ];

        if ($connection->getContextKey()) {
            $headers['X-Vehicle-Data-Context'] = $connection->getContextKey();
        }
        if ($connection->getPoolKey()) {
            $headers['X-Vehicle-Data-Pool'] = $connection->getPoolKey();
        }

        $url = rtrim($connection->getBaseUrl(), '/') . $uri;

        try {
            $response = $this->httpClient->request($method, $url, [
                'headers' => $headers,
                'query' => $query,
                'json' => $payload,
                'timeout' => 20,
            ]);

            $statusCode = $response->getStatusCode();
            $data = $response->toArray(false);

            if ($statusCode >= 400) {
                $message = is_array($data) ? (string)($data['message'] ?? ('HTTP ' . $statusCode)) : ('HTTP ' . $statusCode);
                $this->markError($connection, $message);
                throw new \RuntimeException('Fahrzeugdaten-API Fehler: ' . $message);
            }

            $connection->setStatus(VehicleApiConnection::STATUS_CONNECTED);
            $connection->setLastSuccessAt(new \DateTimeImmutable());
            $connection->setLastErrorMessage(null);
            $this->em->flush();

            return is_array($data) ? $data : ['data' => $data];
        } catch (TransportExceptionInterface $e) {
            $this->markError($connection, 'Transportfehler: ' . $e->getMessage());
            $this->logger->error('Vehicle API transport error', [
                'tenant' => $tenant->getId()->toRfc4122(),
                'message' => $e->getMessage(),
            ]);
            throw new \RuntimeException('Fahrzeugdaten-API ist derzeit nicht erreichbar.');
        }
    }

    private function markError(VehicleApiConnection $connection, string $message): void
    {
        $connection->setStatus(VehicleApiConnection::STATUS_ERROR);
        $connection->setLastErrorAt(new \DateTimeImmutable());
        $connection->setLastErrorMessage($this->sanitizeMessage($message));
        $this->em->flush();
    }

    private function sanitizeMessage(string $message): string
    {
        return preg_replace('/Bearer\s+[A-Za-z0-9._\-]+/', 'Bearer ***', $message) ?? 'Unbekannter Fehler';
    }

    private function getConnection(Tenant $tenant): VehicleApiConnection
    {
        $connection = $this->em->getRepository(VehicleApiConnection::class)->findOneBy([
            'tenant' => $tenant,
            'isActive' => true,
        ]);

        if (!$connection instanceof VehicleApiConnection) {
            throw new \RuntimeException('Keine aktive Vehicle-API-Verbindung für diesen Mandanten konfiguriert.');
        }

        return $connection;
    }
}

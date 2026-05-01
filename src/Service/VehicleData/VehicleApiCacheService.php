<?php

namespace App\Service\VehicleData;

use App\Entity\Core\Tenant;
use App\Entity\VehicleData\VehicleApiCache;
use Doctrine\ORM\EntityManagerInterface;

class VehicleApiCacheService
{
    private const TTL_BY_ENDPOINT = [
        'types' => 86400,
        'brands' => 86400,
        'series' => 86400,
        'models' => 43200,
        'engines' => 43200,
        'engine-details' => 3600,
    ];

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function get(Tenant $tenant, string $endpoint, array $params = []): ?array
    {
        $cacheKey = $this->createCacheKey($tenant, $endpoint, $params);
        $cache = $this->em->getRepository(VehicleApiCache::class)->findOneBy(['cacheKey' => $cacheKey]);

        if (!$cache instanceof VehicleApiCache) {
            return null;
        }

        if ($cache->isExpired()) {
            $this->em->remove($cache);
            $this->em->flush();
            return null;
        }

        return $cache->getResponseJson();
    }

    public function put(Tenant $tenant, string $endpoint, array $params, array $response): void
    {
        $cacheKey = $this->createCacheKey($tenant, $endpoint, $params);
        $cache = $this->em->getRepository(VehicleApiCache::class)->findOneBy(['cacheKey' => $cacheKey]);
        if (!$cache instanceof VehicleApiCache) {
            $cache = new VehicleApiCache();
            $cache->setTenant($tenant);
            $cache->setCacheKey($cacheKey);
            $cache->setEndpoint($endpoint);
            $cache->setParamsHash($this->paramsHash($params));
            $this->em->persist($cache);
        }

        $ttl = $this->ttlForEndpoint($endpoint);
        $cache->setResponseJson($response);
        $cache->setExpiresAt(new \DateTimeImmutable('+' . $ttl . ' seconds'));

        $this->em->flush();
    }

    public function clear(?Tenant $tenant = null): int
    {
        $qb = $this->em->createQueryBuilder()->delete(VehicleApiCache::class, 'c');
        if ($tenant !== null) {
            $qb->where('c.tenant = :tenant')->setParameter('tenant', $tenant);
        }

        return $qb->getQuery()->execute();
    }

    private function createCacheKey(Tenant $tenant, string $endpoint, array $params): string
    {
        return sha1($tenant->getId()->toRfc4122() . '|' . $endpoint . '|' . $this->paramsHash($params));
    }

    private function paramsHash(array $params): string
    {
        ksort($params);
        return hash('sha256', json_encode($params, JSON_THROW_ON_ERROR));
    }

    private function ttlForEndpoint(string $endpoint): int
    {
        foreach (self::TTL_BY_ENDPOINT as $needle => $ttl) {
            if (str_contains($endpoint, $needle)) {
                return $ttl;
            }
        }

        return 3600;
    }
}

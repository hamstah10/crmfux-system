<?php

namespace App\Service\Analytics\Query;

use App\Entity\Core\Tenant;
use App\Entity\VehicleData\StageSelection;
use App\Entity\CRM\Vehicle;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;

class VehicleAnalyticsQuery
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function getStats(Tenant $tenant, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $vqb = fn() => $this->em->createQueryBuilder()
            ->from(Vehicle::class, 'v')
            ->where('IDENTITY(v.tenant) = :tenantId')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY);

        $topMakes = (clone $vqb())
            ->select('v.make, COUNT(v.id) as cnt')
            ->groupBy('v.make')
            ->orderBy('cnt', 'DESC')
            ->setMaxResults(10)
            ->getQuery()->getResult();

        $topModels = (clone $vqb())
            ->select("CONCAT(v.make, ' ', v.model) as model, COUNT(v.id) as cnt")
            ->groupBy('v.make', 'v.model')
            ->orderBy('cnt', 'DESC')
            ->setMaxResults(10)
            ->getQuery()->getResult();

        $byFuel = (clone $vqb())
            ->select('COALESCE(v.fuelType, \'Unbekannt\') as fuel, COUNT(v.id) as cnt')
            ->groupBy('v.fuelType')
            ->orderBy('cnt', 'DESC')
            ->getQuery()->getResult();

        $sqb = fn() => $this->em->createQueryBuilder()
            ->from(StageSelection::class, 's')
            ->where('IDENTITY(s.tenant) = :tenantId')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY);

        $topStages = (clone $sqb())
            ->select('s.stageName, COUNT(s.id) as cnt')
            ->andWhere('s.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->groupBy('s.stageName')
            ->orderBy('cnt', 'DESC')
            ->setMaxResults(10)
            ->getQuery()->getResult();

        $avgGainHp = (float) (clone $sqb())
            ->select('COALESCE(AVG(s.powerGainHp), 0)')
            ->andWhere('s.powerGainHp IS NOT NULL')
            ->getQuery()->getSingleScalarResult();

        $avgGainNm = (float) (clone $sqb())
            ->select('COALESCE(AVG(s.torqueGainNm), 0)')
            ->andWhere('s.torqueGainNm IS NOT NULL')
            ->getQuery()->getSingleScalarResult();

        return compact('topMakes', 'topModels', 'byFuel', 'topStages', 'avgGainHp', 'avgGainNm');
    }
}

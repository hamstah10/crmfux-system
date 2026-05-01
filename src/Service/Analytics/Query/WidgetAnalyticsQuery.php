<?php

namespace App\Service\Analytics\Query;

use App\Entity\Core\Tenant;
use App\Entity\Widget\WidgetSubmission;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;

class WidgetAnalyticsQuery
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function getStats(Tenant $tenant, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $qb = fn() => $this->em->createQueryBuilder()
            ->from(WidgetSubmission::class, 'ws')
            ->where('IDENTITY(ws.tenant) = :tenantId')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY);

        $total = (int) (clone $qb())
            ->select('COUNT(ws.id)')
            ->andWhere('ws.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $withLead = (int) (clone $qb())
            ->select('COUNT(ws.id)')
            ->andWhere('ws.lead IS NOT NULL')
            ->andWhere('ws.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $bySource = (clone $qb())
            ->select('COALESCE(ws.sourceUrl, \'Direkt\') as src, COUNT(ws.id) as cnt')
            ->andWhere('ws.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->groupBy('ws.sourceUrl')
            ->orderBy('cnt', 'DESC')
            ->setMaxResults(10)
            ->getQuery()->getResult();

        $overTime = (clone $qb())
            ->select('SUBSTRING(ws.createdAt, 1, 10) as day, COUNT(ws.id) as cnt')
            ->andWhere('ws.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->groupBy('day')
            ->orderBy('day', 'ASC')
            ->getQuery()->getResult();

        $conversionRate = $total > 0 ? round($withLead / $total * 100, 1) : 0.0;

        return compact('total', 'withLead', 'bySource', 'overTime', 'conversionRate');
    }
}

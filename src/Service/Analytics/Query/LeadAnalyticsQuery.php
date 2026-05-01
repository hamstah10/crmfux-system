<?php

namespace App\Service\Analytics\Query;

use App\Entity\Core\Tenant;
use App\Entity\CRM\Lead;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;

class LeadAnalyticsQuery
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function getStats(Tenant $tenant, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $qb = fn() => $this->em->createQueryBuilder()
            ->from(Lead::class, 'l')
            ->where('IDENTITY(l.tenant) = :tenantId')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY);

        $total = (int) (clone $qb())
            ->select('COUNT(l.id)')
            ->andWhere('l.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $byStatus = (clone $qb())
            ->select('l.status, COUNT(l.id) as cnt')
            ->andWhere('l.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->groupBy('l.status')
            ->getQuery()->getResult();

        $bySource = (clone $qb())
            ->select('COALESCE(l.source, \'Direkt\') as src, COUNT(l.id) as cnt')
            ->andWhere('l.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->groupBy('l.source')
            ->orderBy('cnt', 'DESC')
            ->setMaxResults(10)
            ->getQuery()->getResult();

        $byPriority = (clone $qb())
            ->select('l.priority, COUNT(l.id) as cnt')
            ->andWhere('l.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->groupBy('l.priority')
            ->getQuery()->getResult();

        $converted = (int) (clone $qb())
            ->select('COUNT(l.id)')
            ->andWhere('l.status = :status')
            ->andWhere('l.createdAt BETWEEN :from AND :to')
            ->setParameter('status', 'converted')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $lost = (int) (clone $qb())
            ->select('COUNT(l.id)')
            ->andWhere('l.status = :status')
            ->andWhere('l.createdAt BETWEEN :from AND :to')
            ->setParameter('status', 'lost')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $lostReasons = (clone $qb())
            ->select('COALESCE(l.lostReason, \'Kein Grund\') as reason, COUNT(l.id) as cnt')
            ->andWhere('l.status = :status')
            ->andWhere('l.createdAt BETWEEN :from AND :to')
            ->setParameter('status', 'lost')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->groupBy('l.lostReason')
            ->getQuery()->getResult();

        $overTime = (clone $qb())
            ->select('SUBSTRING(l.createdAt, 1, 10) as day, COUNT(l.id) as cnt')
            ->andWhere('l.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->groupBy('day')
            ->orderBy('day', 'ASC')
            ->getQuery()->getResult();

        $conversionRate = $total > 0 ? round($converted / $total * 100, 1) : 0.0;

        return compact('total', 'byStatus', 'bySource', 'byPriority', 'converted', 'lost', 'lostReasons', 'overTime', 'conversionRate');
    }
}

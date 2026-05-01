<?php

namespace App\Service\Analytics\Query;

use App\Entity\Core\Tenant;
use App\Entity\CRM\Quote;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;

class QuoteAnalyticsQuery
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function getStats(Tenant $tenant, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $qb = fn() => $this->em->createQueryBuilder()
            ->from(Quote::class, 'q')
            ->where('IDENTITY(q.tenant) = :tenantId')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY);

        $total = (int) (clone $qb())
            ->select('COUNT(q.id)')
            ->andWhere('q.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $byStatus = (clone $qb())
            ->select('q.status, COUNT(q.id) as cnt, COALESCE(SUM(q.totalGross), 0) as total_gross')
            ->andWhere('q.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->groupBy('q.status')
            ->getQuery()->getResult();

        $accepted = (int) (clone $qb())
            ->select('COUNT(q.id)')
            ->andWhere('q.status = :status')
            ->andWhere('q.createdAt BETWEEN :from AND :to')
            ->setParameter('status', 'accepted')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $openValue = (float) (clone $qb())
            ->select('COALESCE(SUM(q.totalGross), 0)')
            ->andWhere('q.status IN (:statuses)')
            ->andWhere('q.createdAt BETWEEN :from AND :to')
            ->setParameter('statuses', ['draft', 'sent'])
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $wonValue = (float) (clone $qb())
            ->select('COALESCE(SUM(q.totalGross), 0)')
            ->andWhere('q.status = :status')
            ->andWhere('q.createdAt BETWEEN :from AND :to')
            ->setParameter('status', 'accepted')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $avgValue = $total > 0 ? (float) (clone $qb())
            ->select('COALESCE(AVG(q.totalGross), 0)')
            ->andWhere('q.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult() : 0.0;

        $conversionRate = $total > 0 ? round($accepted / $total * 100, 1) : 0.0;

        return compact('total', 'byStatus', 'accepted', 'openValue', 'wonValue', 'avgValue', 'conversionRate');
    }
}

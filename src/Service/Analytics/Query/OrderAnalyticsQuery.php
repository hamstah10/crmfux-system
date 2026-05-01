<?php

namespace App\Service\Analytics\Query;

use App\Entity\Core\Tenant;
use App\Entity\CRM\Order;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;

class OrderAnalyticsQuery
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function getStats(Tenant $tenant, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $qb = fn() => $this->em->createQueryBuilder()
            ->from(Order::class, 'o')
            ->where('IDENTITY(o.tenant) = :tenantId')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY);

        $total = (int) (clone $qb())
            ->select('COUNT(o.id)')
            ->andWhere('o.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $byStatus = (clone $qb())
            ->select('o.status, COUNT(o.id) as cnt')
            ->andWhere('o.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->groupBy('o.status')
            ->getQuery()->getResult();

        $completed = (int) (clone $qb())
            ->select('COUNT(o.id)')
            ->andWhere('o.status = :status')
            ->andWhere('o.createdAt BETWEEN :from AND :to')
            ->setParameter('status', 'completed')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $revenue = (float) (clone $qb())
            ->select('COALESCE(SUM(o.totalGross), 0)')
            ->andWhere('o.status = :status')
            ->andWhere('o.createdAt BETWEEN :from AND :to')
            ->setParameter('status', 'completed')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $potential = (float) (clone $qb())
            ->select('COALESCE(SUM(o.totalGross), 0)')
            ->andWhere('o.status IN (:statuses)')
            ->andWhere('o.createdAt BETWEEN :from AND :to')
            ->setParameter('statuses', ['pending', 'in_progress'])
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $avgValue = $total > 0 ? (float) (clone $qb())
            ->select('COALESCE(AVG(o.totalGross), 0)')
            ->andWhere('o.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult() : 0.0;

        $overTime = (clone $qb())
            ->select('SUBSTRING(o.createdAt, 1, 10) as day, COUNT(o.id) as cnt, COALESCE(SUM(o.totalGross), 0) as gross')
            ->andWhere('o.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->groupBy('day')
            ->orderBy('day', 'ASC')
            ->getQuery()->getResult();

        return compact('total', 'byStatus', 'completed', 'revenue', 'potential', 'avgValue', 'overTime');
    }
}

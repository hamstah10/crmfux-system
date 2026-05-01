<?php

namespace App\Service\Analytics\Query;

use App\Entity\Core\Tenant;
use App\Entity\Billing\Invoice;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;

class InvoiceAnalyticsQuery
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function getStats(Tenant $tenant, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $qb = fn() => $this->em->createQueryBuilder()
            ->from(Invoice::class, 'i')
            ->where('IDENTITY(i.tenant) = :tenantId')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY);

        $total = (int) (clone $qb())
            ->select('COUNT(i.id)')
            ->andWhere('i.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $byStatus = (clone $qb())
            ->select('i.status, COUNT(i.id) as cnt, COALESCE(SUM(i.grossAmount), 0) as gross')
            ->andWhere('i.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->groupBy('i.status')
            ->getQuery()->getResult();

        $paid = (float) (clone $qb())
            ->select('COALESCE(SUM(i.grossAmount), 0)')
            ->andWhere('i.status = :status')
            ->andWhere('i.createdAt BETWEEN :from AND :to')
            ->setParameter('status', 'paid')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $open = (float) (clone $qb())
            ->select('COALESCE(SUM(i.grossAmount), 0)')
            ->andWhere('i.status IN (:statuses)')
            ->andWhere('i.createdAt BETWEEN :from AND :to')
            ->setParameter('statuses', ['created', 'sent'])
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $overdue = (int) (clone $qb())
            ->select('COUNT(i.id)')
            ->andWhere('i.status = :status')
            ->setParameter('status', 'overdue')
            ->getQuery()->getSingleScalarResult();

        $overdueAmount = (float) (clone $qb())
            ->select('COALESCE(SUM(i.grossAmount), 0)')
            ->andWhere('i.status = :status')
            ->setParameter('status', 'overdue')
            ->getQuery()->getSingleScalarResult();

        $byProvider = (clone $qb())
            ->select('i.provider, COUNT(i.id) as cnt')
            ->andWhere('i.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->groupBy('i.provider')
            ->getQuery()->getResult();

        return compact('total', 'byStatus', 'paid', 'open', 'overdue', 'overdueAmount', 'byProvider');
    }
}

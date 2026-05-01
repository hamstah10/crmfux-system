<?php

namespace App\Service\Analytics\Query;

use App\Entity\Core\Tenant;
use App\Entity\Billing\Payment;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;

class PaymentAnalyticsQuery
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function getStats(Tenant $tenant, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $qb = fn() => $this->em->createQueryBuilder()
            ->from(Payment::class, 'p')
            ->where('IDENTITY(p.tenant) = :tenantId')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY);

        $paidInPeriod = (float) (clone $qb())
            ->select('COALESCE(SUM(p.amount), 0)')
            ->andWhere('p.status = :status')
            ->andWhere('p.paidAt BETWEEN :from AND :to')
            ->setParameter('status', 'paid')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $openAmount = (float) (clone $qb())
            ->select('COALESCE(SUM(p.amount), 0)')
            ->andWhere('p.status = :status')
            ->setParameter('status', 'pending')
            ->getQuery()->getSingleScalarResult();

        $pendingCount = (int) (clone $qb())
            ->select('COUNT(p.id)')
            ->andWhere('p.status = :status')
            ->setParameter('status', 'pending')
            ->getQuery()->getSingleScalarResult();

        $paidCount = (int) (clone $qb())
            ->select('COUNT(p.id)')
            ->andWhere('p.status = :status')
            ->andWhere('p.paidAt BETWEEN :from AND :to')
            ->setParameter('status', 'paid')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $byMethod = (clone $qb())
            ->select('p.paymentMethod, COUNT(p.id) as cnt, COALESCE(SUM(p.amount), 0) as total')
            ->andWhere('p.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->groupBy('p.paymentMethod')
            ->getQuery()->getResult();

        return compact('paidInPeriod', 'openAmount', 'pendingCount', 'paidCount', 'byMethod');
    }
}

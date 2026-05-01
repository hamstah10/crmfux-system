<?php

namespace App\Repository\Billing;

use App\Entity\Billing\Payment;
use App\Entity\Core\Tenant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Payment::class);
    }

    public function findByToken(string $token): ?Payment
    {
        return $this->findOneBy(['publicToken' => $token]);
    }

    public function findByTenant(Tenant $tenant, int $limit = 50): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.tenant = :tenant')
            ->setParameter('tenant', $tenant->getId()->toBinary())
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countPendingByTenant(Tenant $tenant): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.tenant = :tenant')
            ->andWhere('p.status = :status')
            ->setParameter('tenant', $tenant->getId()->toBinary())
            ->setParameter('status', Payment::STATUS_PENDING)
            ->getQuery()
            ->getSingleScalarResult();
    }
}

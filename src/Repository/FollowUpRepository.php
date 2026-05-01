<?php

namespace App\Repository;

use App\Entity\Core\Tenant;
use App\Entity\CRM\FollowUp;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class FollowUpRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FollowUp::class);
    }

    public function countOverdue(Tenant $tenant): int
    {
        return (int) $this->createQueryBuilder('f')
            ->select('COUNT(f.id)')
            ->andWhere('f.tenant = :t')
            ->andWhere('f.isDone = false')
            ->andWhere('f.dueAt < :now')
            ->setParameter('t', $tenant->getId()->toBinary())
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()->getSingleScalarResult();
    }

    public function countDueToday(Tenant $tenant): int
    {
        return (int) $this->createQueryBuilder('f')
            ->select('COUNT(f.id)')
            ->andWhere('f.tenant = :t')
            ->andWhere('f.isDone = false')
            ->andWhere('f.dueAt >= :start')
            ->andWhere('f.dueAt < :end')
            ->setParameter('t', $tenant->getId()->toBinary())
            ->setParameter('start', new \DateTimeImmutable('today'))
            ->setParameter('end', new \DateTimeImmutable('tomorrow'))
            ->getQuery()->getSingleScalarResult();
    }

    /** @return FollowUp[] */
    public function findDueToday(Tenant $tenant): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.tenant = :t')
            ->andWhere('f.isDone = false')
            ->andWhere('f.dueAt < :end')
            ->setParameter('t', $tenant->getId()->toBinary())
            ->setParameter('end', new \DateTimeImmutable('tomorrow'))
            ->orderBy('f.dueAt', 'ASC')
            ->setMaxResults(5)
            ->getQuery()->getResult();
    }

    /** @return FollowUp[] */
    public function findOpenByTenant(Tenant $tenant, int $limit = 10): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.tenant = :t')
            ->andWhere('f.isDone = false')
            ->setParameter('t', $tenant->getId()->toBinary())
            ->orderBy('f.dueAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()->getResult();
    }
}

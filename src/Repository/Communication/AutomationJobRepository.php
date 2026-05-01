<?php

namespace App\Repository\Communication;

use App\Entity\Communication\AutomationJob;
use App\Entity\Communication\AutomationRule;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class AutomationJobRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutomationJob::class);
    }

    public function findDueJobs(int $limit = 100): array
    {
        return $this->createQueryBuilder('j')
            ->where('j.status = :pending')
            ->andWhere('j.scheduledAt <= :now')
            ->setParameter('pending', AutomationJob::STATUS_PENDING)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('j.scheduledAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findPendingForRuleAndEntity(
        AutomationRule $rule,
        string         $entityType,
        int            $entityId,
    ): ?AutomationJob {
        return $this->createQueryBuilder('j')
            ->where('j.rule = :rule')
            ->andWhere('j.entityType = :type')
            ->andWhere('j.entityId = :id')
            ->andWhere('j.status = :pending')
            ->setParameter('rule', $rule->getId())
            ->setParameter('type', $entityType)
            ->setParameter('id', $entityId)
            ->setParameter('pending', AutomationJob::STATUS_PENDING)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findPendingForEntity(string $entityType, int $entityId): array
    {
        return $this->createQueryBuilder('j')
            ->where('j.entityType = :type')
            ->andWhere('j.entityId = :id')
            ->andWhere('j.status = :pending')
            ->setParameter('type', $entityType)
            ->setParameter('id', $entityId)
            ->setParameter('pending', AutomationJob::STATUS_PENDING)
            ->getQuery()
            ->getResult();
    }
}

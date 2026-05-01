<?php

namespace App\Repository\Communication;

use App\Entity\Communication\AutomationRule;
use App\Entity\Core\Tenant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class AutomationRuleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutomationRule::class);
    }

    public function findActiveTriggerRules(Tenant $tenant, string $triggerKey): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.tenant = :tenant')
            ->andWhere('r.triggerKey = :key')
            ->andWhere('r.isActive = true')
            ->setParameter('tenant', $tenant->getId()->toBinary())
            ->setParameter('key', $triggerKey)
            ->getQuery()
            ->getResult();
    }

    public function findByTenant(Tenant $tenant): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.tenant = :tenant')
            ->setParameter('tenant', $tenant->getId()->toBinary())
            ->orderBy('r.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}

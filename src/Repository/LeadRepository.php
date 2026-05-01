<?php

namespace App\Repository;

use App\Entity\CRM\Lead;
use App\Entity\Core\Tenant;
use App\Enum\LeadStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Lead> */
class LeadRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Lead::class);
    }

    /** @return Lead[] */
    public function findByTenant(Tenant $tenant): array
    {
        return $this->createQueryBuilder('l')
            ->andWhere('l.tenant = :tenant')
            ->setParameter('tenant', $tenant)
            ->orderBy('l.createdAt', 'DESC')
            ->getQuery()->getResult();
    }

    public function countByTenantAndStatus(Tenant $tenant, LeadStatus $status): int
    {
        return (int) $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->andWhere('l.tenant = :tenant')
            ->andWhere('l.status = :status')
            ->setParameter('tenant', $tenant)
            ->setParameter('status', $status)
            ->getQuery()->getSingleScalarResult();
    }
}

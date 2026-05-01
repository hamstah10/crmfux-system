<?php

namespace App\Repository\Communication;

use App\Entity\Communication\EmailTemplate;
use App\Entity\Core\Tenant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class EmailTemplateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EmailTemplate::class);
    }

    /** Returns tenant-specific templates + global system templates for a tenant. */
    public function findAllForTenant(Tenant $tenant): array
    {
        return $this->createQueryBuilder('t')
            ->where('t.tenant = :tenant OR t.tenant IS NULL')
            ->setParameter('tenant', $tenant->getId()->toBinary())
            ->orderBy('t.isSystemTemplate', 'ASC')
            ->addOrderBy('t.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}

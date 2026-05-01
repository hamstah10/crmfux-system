<?php

namespace App\Repository;

use App\Entity\CRM\Quote;
use App\Entity\Core\Tenant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Quote> */
class QuoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Quote::class);
    }

    /** @return Quote[] */
    public function findByTenant(Tenant $tenant): array
    {
        return $this->createQueryBuilder('q')
            ->andWhere('q.tenant = :tenant')
            ->setParameter('tenant', $tenant)
            ->orderBy('q.createdAt', 'DESC')
            ->getQuery()->getResult();
    }
}

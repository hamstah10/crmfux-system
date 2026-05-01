<?php

namespace App\Repository\Catalog;

use App\Entity\Catalog\CatalogItem;
use App\Entity\Core\Tenant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CatalogItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CatalogItem::class);
    }

    /** @return CatalogItem[] */
    public function findActiveForTenant(Tenant $tenant): array
    {
        return $this->createQueryBuilder('ci')
            ->where('ci.tenant = :tenant')
            ->andWhere('ci.status = :status')
            ->setParameter('tenant', $tenant)
            ->setParameter('status', CatalogItem::STATUS_ACTIVE)
            ->orderBy('ci.sortOrder', 'ASC')
            ->addOrderBy('ci.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return CatalogItem[] */
    public function findWidgetVisibleForTenant(Tenant $tenant): array
    {
        return $this->createQueryBuilder('ci')
            ->where('ci.tenant = :tenant')
            ->andWhere('ci.status = :status')
            ->andWhere('ci.visibility IN (:vis)')
            ->setParameter('tenant', $tenant)
            ->setParameter('status', CatalogItem::STATUS_ACTIVE)
            ->setParameter('vis', [CatalogItem::VISIBILITY_WIDGET, CatalogItem::VISIBILITY_PUBLIC])
            ->orderBy('ci.sortOrder', 'ASC')
            ->addOrderBy('ci.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}

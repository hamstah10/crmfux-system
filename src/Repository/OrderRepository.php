<?php

namespace App\Repository;

use App\Entity\CRM\Order;
use App\Entity\Core\Tenant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Order> */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    /** @return Order[] */
    public function findByTenant(Tenant $tenant): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.tenant = :tenant')
            ->setParameter('tenant', $tenant)
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()->getResult();
    }
}

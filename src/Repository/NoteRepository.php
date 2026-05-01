<?php

namespace App\Repository;

use App\Entity\Core\Tenant;
use App\Entity\CRM\Note;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class NoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Note::class);
    }

    /** @return Note[] */
    public function findForEntity(Tenant $tenant, string $entityType, string $entityId): array
    {
        return $this->createQueryBuilder('n')
            ->andWhere('n.tenant = :t')
            ->andWhere('n.entityType = :type')
            ->andWhere('n.entityId = :id')
            ->setParameter('t', $tenant->getId()->toBinary())
            ->setParameter('type', $entityType)
            ->setParameter('id', $entityId)
            ->orderBy('n.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}

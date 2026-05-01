<?php

namespace App\Service\Analytics\Query;

use App\Entity\Core\Tenant;
use App\Entity\CRM\CommunicationLog;
use App\Entity\Communication\AutomationJob;
use App\Entity\CRM\FollowUp;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;

class CommunicationAnalyticsQuery
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function getStats(Tenant $tenant, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $clqb = fn() => $this->em->createQueryBuilder()
            ->from(CommunicationLog::class, 'cl')
            ->where('IDENTITY(cl.tenant) = :tenantId')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY);

        $sent = (int) (clone $clqb())
            ->select('COUNT(cl.id)')
            ->andWhere('cl.status = :status')
            ->andWhere('cl.createdAt BETWEEN :from AND :to')
            ->setParameter('status', 'sent')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $failed = (int) (clone $clqb())
            ->select('COUNT(cl.id)')
            ->andWhere('cl.status = :status')
            ->andWhere('cl.createdAt BETWEEN :from AND :to')
            ->setParameter('status', 'failed')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $ajqb = fn() => $this->em->createQueryBuilder()
            ->from(AutomationJob::class, 'aj')
            ->where('IDENTITY(aj.tenant) = :tenantId')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY);

        $automationsDone = (int) (clone $ajqb())
            ->select('COUNT(aj.id)')
            ->andWhere('aj.status = :status')
            ->andWhere('aj.executedAt BETWEEN :from AND :to')
            ->setParameter('status', 'done')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $automationsFailed = (int) (clone $ajqb())
            ->select('COUNT(aj.id)')
            ->andWhere('aj.status = :status')
            ->andWhere('aj.executedAt BETWEEN :from AND :to')
            ->setParameter('status', 'failed')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $fuqb = fn() => $this->em->createQueryBuilder()
            ->from(FollowUp::class, 'fu')
            ->where('IDENTITY(fu.tenant) = :tenantId')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY);

        $openFollowUps = (int) (clone $fuqb())
            ->select('COUNT(fu.id)')
            ->andWhere('fu.isDone = false')
            ->getQuery()->getSingleScalarResult();

        $overdueFollowUps = (int) (clone $fuqb())
            ->select('COUNT(fu.id)')
            ->andWhere('fu.isDone = false')
            ->andWhere('fu.dueAt < :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()->getSingleScalarResult();

        return compact('sent', 'failed', 'automationsDone', 'automationsFailed', 'openFollowUps', 'overdueFollowUps');
    }
}

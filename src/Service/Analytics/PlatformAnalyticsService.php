<?php

namespace App\Service\Analytics;

use App\Entity\Core\Tenant;
use App\Entity\Core\TenantModule;
use App\Entity\Core\TenantSubscription;
use App\Entity\PlatformBilling\PlatformInvoice;
use App\Entity\VehicleData\VehicleApiConnection;
use App\Entity\CRM\Lead;
use App\Entity\CRM\Order;
use App\Entity\Billing\Invoice;
use App\Entity\Widget\WidgetSubmission;
use App\Entity\Core\Module;
use Doctrine\ORM\EntityManagerInterface;

class PlatformAnalyticsService
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function getOverview(\DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $subs = $this->em->getRepository(TenantSubscription::class);

        $active    = (int) $subs->count(['status' => 'active']);
        $trial     = (int) $subs->count(['status' => 'trial']);
        $cancelled = (int) $subs->count(['status' => 'cancelled']);
        $pastDue   = (int) $subs->count(['status' => 'past_due']);

        $newTenants = (int) $this->em->createQueryBuilder()
            ->select('COUNT(t.id)')
            ->from(Tenant::class, 't')
            ->where('t.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $mrr = $this->calculateMrr();
        $arr = round($mrr * 12, 2);

        $churnRate = $this->calculateChurnRate($from, $to);

        return compact('active', 'trial', 'cancelled', 'pastDue', 'newTenants', 'mrr', 'arr', 'churnRate');
    }

    public function getRevenueStats(\DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $qb = fn() => $this->em->createQueryBuilder()
            ->from(PlatformInvoice::class, 'pi');

        $paidRevenue = (float) (clone $qb())
            ->select('COALESCE(SUM(pi.grossAmount), 0)')
            ->where('pi.paymentStatus = :paid')
            ->andWhere('pi.invoiceDate BETWEEN :from AND :to')
            ->setParameter('paid', 'paid')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $openInvoices = (int) (clone $qb())
            ->select('COUNT(pi.id)')
            ->where('pi.paymentStatus = :open')
            ->setParameter('open', 'open')
            ->getQuery()->getSingleScalarResult();

        $overdueInvoices = (int) (clone $qb())
            ->select('COUNT(pi.id)')
            ->where('pi.status = :overdue')
            ->setParameter('overdue', 'overdue')
            ->getQuery()->getSingleScalarResult();

        $overTime = $this->em->getConnection()->executeQuery(
            <<<'SQL'
                SELECT DATE(invoice_date) AS day, COALESCE(SUM(gross_amount), 0) AS gross
                FROM platform_invoices
                WHERE payment_status = :paid
                  AND invoice_date BETWEEN :from AND :to
                GROUP BY DATE(invoice_date)
                ORDER BY day ASC
            SQL,
            [
                'paid' => 'paid',
                'from' => $from->format('Y-m-d'),
                'to' => $to->format('Y-m-d'),
            ]
        )->fetchAllAssociative();

        return compact('paidRevenue', 'openInvoices', 'overdueInvoices', 'overTime');
    }

    public function getModuleStats(): array
    {
        $modules = $this->em->getRepository(Module::class)->findAll();
        $result  = [];

        foreach ($modules as $module) {
            $count = (int) $this->em->createQueryBuilder()
                ->select('COUNT(tm.id)')
                ->from(TenantModule::class, 'tm')
                ->where('tm.module = :module')
                ->andWhere('tm.isEnabled = true')
                ->setParameter('module', $module)
                ->getQuery()->getSingleScalarResult();

            $result[] = ['key' => $module->getKey(), 'name' => $module->getName(), 'count' => $count];
        }

        usort($result, fn($a, $b) => $b['count'] <=> $a['count']);
        return $result;
    }

    public function getUsageStats(\DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $leadsTotal = (int) $this->em->createQueryBuilder()
            ->select('COUNT(l.id)')->from(Lead::class, 'l')
            ->where('l.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $ordersTotal = (int) $this->em->createQueryBuilder()
            ->select('COUNT(o.id)')->from(Order::class, 'o')
            ->where('o.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $invoicesTotal = (int) $this->em->createQueryBuilder()
            ->select('COUNT(i.id)')->from(Invoice::class, 'i')
            ->where('i.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $widgetLeads = (int) $this->em->createQueryBuilder()
            ->select('COUNT(ws.id)')->from(WidgetSubmission::class, 'ws')
            ->where('ws.lead IS NOT NULL')
            ->andWhere('ws.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $activeTenants = (int) $this->em->createQueryBuilder()
            ->select('COUNT(DISTINCT t.id)')->from(Tenant::class, 't')
            ->where('t.isActive = true')
            ->getQuery()->getSingleScalarResult();

        return compact('leadsTotal', 'ordersTotal', 'invoicesTotal', 'widgetLeads', 'activeTenants');
    }

    public function getApiStats(): array
    {
        $total = (int) $this->em->getRepository(VehicleApiConnection::class)->count([]);
        $active = (int) $this->em->getRepository(VehicleApiConnection::class)->count(['status' => 'connected']);
        $errors = (int) $this->em->getRepository(VehicleApiConnection::class)->count(['status' => 'error']);

        return compact('total', 'active', 'errors');
    }

    public function getMrr(): float { return $this->calculateMrr(); }
    public function getArr(): float { return round($this->calculateMrr() * 12, 2); }

    private function calculateMrr(): float
    {
        $subs = $this->em->getRepository(TenantSubscription::class)->findBy(['status' => 'active']);
        $mrr = 0.0;
        foreach ($subs as $sub) {
            $gross = (float) ($sub->getPriceGross() ?? '0.00');
            if ($sub->getBillingInterval() === 'yearly') $gross /= 12;
            $mrr += $gross;
        }
        return round($mrr, 2);
    }

    private function calculateChurnRate(\DateTimeInterface $from, \DateTimeInterface $to): float
    {
        $cancelled = (int) $this->em->createQueryBuilder()
            ->select('COUNT(ts.id)')
            ->from(TenantSubscription::class, 'ts')
            ->where('ts.cancelledAt BETWEEN :from AND :to')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();

        $activeAtStart = (int) $this->em->createQueryBuilder()
            ->select('COUNT(ts.id)')
            ->from(TenantSubscription::class, 'ts')
            ->where('ts.status IN (:statuses)')
            ->andWhere('ts.createdAt < :from')
            ->setParameter('statuses', ['active', 'trial', 'past_due'])
            ->setParameter('from', $from)
            ->getQuery()->getSingleScalarResult();

        return $activeAtStart > 0 ? round($cancelled / $activeAtStart * 100, 2) : 0.0;
    }
}

<?php

namespace App\Service\PlatformBilling;

use App\Entity\Core\Tenant;
use App\Entity\Core\TenantSubscription;
use App\Entity\Core\User;
use App\Entity\CRM\Lead;
use Doctrine\ORM\EntityManagerInterface;

class LimitCheckerService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    public function canCreateUser(Tenant $tenant): bool
    {
        return $this->withinLimit($tenant, 'users', $this->countUsers($tenant));
    }

    public function canCreateLead(Tenant $tenant): bool
    {
        return $this->withinLimit($tenant, 'leadsPerMonth', $this->countLeadsThisMonth($tenant));
    }

    public function canUseVehicleApi(Tenant $tenant): bool
    {
        $usage = (int) ($this->getUsage($tenant)['apiRequestsPerMonth'] ?? 0);
        return $this->withinLimit($tenant, 'apiRequestsPerMonth', $usage);
    }

    public function canAddWidgetDomain(Tenant $tenant): bool
    {
        return $this->withinLimit($tenant, 'widgetDomains', $this->countWidgetDomains($tenant));
    }

    public function canUploadFile(Tenant $tenant, int $fileSize): bool
    {
        $limitGb = $this->getLimit($tenant, 'storageGb');
        if ($limitGb === null || $limitGb === 'custom') {
            return true;
        }
        $usedBytes = (int) ($this->getUsage($tenant)['storageBytes'] ?? 0);
        return ($usedBytes + $fileSize) <= ((int) $limitGb * 1024 * 1024 * 1024);
    }

    /**
     * @return array<string, array{used:int|float, limit:int|string|null, percent:?float}>
     */
    public function getLimitUsage(Tenant $tenant): array
    {
        $limits = $this->getLimits($tenant);
        $usage  = $this->getUsage($tenant);

        $rows = [];
        foreach ($limits as $key => $limit) {
            $used = $usage[$key] ?? 0;
            $rows[$key] = [
                'used'    => $used,
                'limit'   => $limit,
                'percent' => (is_numeric($limit) && $limit > 0)
                    ? min(100.0, round(((float) $used / (float) $limit) * 100, 1))
                    : null,
            ];
        }

        return $rows;
    }

    /** @return array<string, int|float> */
    public function getUsage(Tenant $tenant): array
    {
        return [
            'users'              => $this->countUsers($tenant),
            'leadsPerMonth'      => $this->countLeadsThisMonth($tenant),
            'vehicles'           => $this->countVehicles($tenant),
            'quotesPerMonth'     => $this->countQuotesThisMonth($tenant),
            'invoicesPerMonth'   => $this->countInvoicesThisMonth($tenant),
            'widgetDomains'      => $this->countWidgetDomains($tenant),
            'storageBytes'       => 0, // wird über file_upload-Modul später befüllt
            'apiRequestsPerMonth'=> 0,
        ];
    }

    public function getLimits(Tenant $tenant): array
    {
        $sub = $this->activeSubscription($tenant);
        if (!$sub) {
            return [];
        }

        // Snapshot bevorzugen, sonst aktueller Plan
        return $sub->getLimitsSnapshot()
            ?? $sub->getPlan()?->getLimitsJson()
            ?? [];
    }

    public function getLimit(Tenant $tenant, string $key): mixed
    {
        return $this->getLimits($tenant)[$key] ?? null;
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function withinLimit(Tenant $tenant, string $key, int|float $current): bool
    {
        $limit = $this->getLimit($tenant, $key);
        if ($limit === null || $limit === 'custom') {
            return true;
        }
        if (!is_numeric($limit)) {
            return true;
        }
        return $current < (float) $limit;
    }

    private function activeSubscription(Tenant $tenant): ?TenantSubscription
    {
        return $this->em->getRepository(TenantSubscription::class)->findOneBy([
            'tenant' => $tenant,
            'status' => 'active',
        ]) ?? $this->em->getRepository(TenantSubscription::class)->findOneBy([
            'tenant' => $tenant,
            'status' => 'trial',
        ]);
    }

    private function countUsers(Tenant $tenant): int
    {
        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(u.id)')->from(User::class, 'u')
            ->where('u.tenant = :t')->andWhere('u.isActive = true')
            ->setParameter('t', $tenant)
            ->getQuery()->getSingleScalarResult();
    }

    private function countLeadsThisMonth(Tenant $tenant): int
    {
        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(l.id)')->from(Lead::class, 'l')
            ->where('l.tenant = :t')
            ->andWhere('l.createdAt >= :start')
            ->setParameter('t', $tenant)
            ->setParameter('start', new \DateTimeImmutable('first day of this month 00:00:00'))
            ->getQuery()->getSingleScalarResult();
    }

    private function countVehicles(Tenant $tenant): int
    {
        try {
            return (int) $this->em->createQueryBuilder()
                ->select('COUNT(v.id)')->from(\App\Entity\CRM\Vehicle::class, 'v')
                ->where('v.tenant = :t')
                ->setParameter('t', $tenant)
                ->getQuery()->getSingleScalarResult();
        } catch (\Throwable) {
            return 0;
        }
    }

    private function countQuotesThisMonth(Tenant $tenant): int
    {
        try {
            return (int) $this->em->createQueryBuilder()
                ->select('COUNT(q.id)')->from(\App\Entity\CRM\Quote::class, 'q')
                ->where('q.tenant = :t')->andWhere('q.createdAt >= :start')
                ->setParameter('t', $tenant)
                ->setParameter('start', new \DateTimeImmutable('first day of this month 00:00:00'))
                ->getQuery()->getSingleScalarResult();
        } catch (\Throwable) {
            return 0;
        }
    }

    private function countInvoicesThisMonth(Tenant $tenant): int
    {
        try {
            return (int) $this->em->createQueryBuilder()
                ->select('COUNT(i.id)')->from(\App\Entity\Billing\Invoice::class, 'i')
                ->where('i.tenant = :t')->andWhere('i.createdAt >= :start')
                ->setParameter('t', $tenant)
                ->setParameter('start', new \DateTimeImmutable('first day of this month 00:00:00'))
                ->getQuery()->getSingleScalarResult();
        } catch (\Throwable) {
            return 0;
        }
    }

    private function countWidgetDomains(Tenant $tenant): int
    {
        try {
            return (int) $this->em->createQueryBuilder()
                ->select('COUNT(w.id)')->from(\App\Entity\Widget\WidgetConfig::class, 'w')
                ->where('w.tenant = :t')
                ->setParameter('t', $tenant)
                ->getQuery()->getSingleScalarResult();
        } catch (\Throwable) {
            return 0;
        }
    }
}

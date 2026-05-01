<?php

namespace App\Service\PlatformBilling;

use App\Dto\PlatformBilling\MoneyDto;
use App\Entity\Core\Module;
use App\Entity\Core\Tenant;
use App\Entity\Core\TenantModule;
use App\Entity\Core\TenantSubscription;
use App\Entity\PlatformBilling\PlatformAddon;
use App\Entity\PlatformBilling\TenantAddon;
use Doctrine\ORM\EntityManagerInterface;

class AccountModuleOverviewService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PricingService $pricing,
        private readonly LimitCheckerService $limits,
    ) {}

    /** @return array<string, mixed> */
    public function getOverviewForTenant(Tenant $tenant): array
    {
        $subscription = $this->getCurrentSubscription($tenant);

        return [
            'subscription'    => $subscription,
            'plan'            => $subscription?->getPlan(),
            'priceBreakdown'  => $subscription ? $this->pricing->calculateSubscriptionTotal($subscription) : null,
            'includedModules' => $this->getIncludedModules($tenant),
            'paidAddons'      => $this->getPaidAddonModules($tenant),
            'tenantAddons'    => $this->getBookedAddons($tenant),
            'available'       => $this->getAvailableUpgrades($tenant),
            'usage'           => $this->limits->getLimitUsage($tenant),
        ];
    }

    public function getCurrentSubscription(Tenant $tenant): ?TenantSubscription
    {
        $repo = $this->em->getRepository(TenantSubscription::class);
        return $repo->findOneBy(['tenant' => $tenant, 'status' => 'active'])
            ?? $repo->findOneBy(['tenant' => $tenant, 'status' => 'trial'])
            ?? $repo->findOneBy(['tenant' => $tenant], ['createdAt' => 'DESC']);
    }

    /** @return TenantModule[] */
    public function getIncludedModules(Tenant $tenant): array
    {
        return $this->em->getRepository(TenantModule::class)->createQueryBuilder('tm')
            ->join('tm.module', 'm')
            ->where('tm.tenant = :t')
            ->andWhere('tm.isEnabled = true')
            ->andWhere('(tm.isIncludedInPlan = true OR m.isCore = true OR tm.isPaidAddon = false)')
            ->orderBy('m.sortOrder', 'ASC')
            ->setParameter('t', $tenant)
            ->getQuery()->getResult();
    }

    /** @return TenantModule[] */
    public function getPaidAddonModules(Tenant $tenant): array
    {
        return $this->em->getRepository(TenantModule::class)->createQueryBuilder('tm')
            ->join('tm.module', 'm')
            ->where('tm.tenant = :t')
            ->andWhere('tm.isPaidAddon = true')
            ->andWhere('tm.isEnabled = true')
            ->orderBy('m.sortOrder', 'ASC')
            ->setParameter('t', $tenant)
            ->getQuery()->getResult();
    }

    /** @return TenantAddon[] */
    public function getBookedAddons(Tenant $tenant): array
    {
        return $this->em->getRepository(TenantAddon::class)->createQueryBuilder('ta')
            ->join('ta.addon', 'a')
            ->where('ta.tenant = :t')
            ->andWhere('ta.status = :s')
            ->orderBy('a.sortOrder', 'ASC')
            ->setParameter('t', $tenant)
            ->setParameter('s', 'active')
            ->getQuery()->getResult();
    }

    /**
     * Module, die für den Tenant noch verfügbar wären (nicht in Plan, nicht aktiv).
     * @return Module[]
     */
    public function getAvailableUpgrades(Tenant $tenant): array
    {
        $allModules = $this->em->getRepository(Module::class)->findBy(
            ['isActive' => true, 'isBookable' => true],
            ['sortOrder' => 'ASC']
        );

        $activeKeys = [];
        foreach ($this->em->getRepository(TenantModule::class)->findBy(['tenant' => $tenant]) as $tm) {
            if ($tm->isEnabled()) {
                $activeKeys[$tm->getModule()?->getKey()] = true;
            }
        }

        $result = [];
        foreach ($allModules as $m) {
            if (isset($activeKeys[$m->getKey()])) {
                continue;
            }
            $result[] = $m;
        }
        return $result;
    }

    /** @return PlatformAddon[] */
    public function getAvailableAddons(Tenant $tenant): array
    {
        return $this->em->getRepository(PlatformAddon::class)->findBy(
            ['isActive' => true],
            ['sortOrder' => 'ASC']
        );
    }

    public function calculateMonthlyTotal(Tenant $tenant): MoneyDto
    {
        $sub = $this->getCurrentSubscription($tenant);
        if (!$sub) {
            return MoneyDto::zero();
        }
        return $this->pricing->calculateSubscriptionTotal($sub)->total;
    }
}

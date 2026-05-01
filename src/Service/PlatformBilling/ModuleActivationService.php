<?php

namespace App\Service\PlatformBilling;

use App\Entity\Core\ActivityLog;
use App\Entity\Core\Module;
use App\Entity\Core\Tenant;
use App\Entity\Core\TenantModule;
use App\Entity\Core\TenantSubscription;
use App\Enum\TenantModuleSource;
use App\Enum\TenantModuleStatus;
use Doctrine\ORM\EntityManagerInterface;

class ModuleActivationService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    /**
     * Synchronisiert die TenantModule-Datensätze gegen den Modul-Set des aktiven Plans.
     * Plan-Module werden aktiviert, paid Add-ons bleiben unangetastet.
     */
    public function syncModulesFromSubscription(TenantSubscription $subscription): void
    {
        $tenant = $subscription->getTenant();
        $plan   = $subscription->getPlan();
        if ($tenant === null || $plan === null) {
            return;
        }

        $planModuleKeys = $plan->getIncludedModuleKeys();
        $modules        = $this->loadModulesByKeys($planModuleKeys);

        foreach ($modules as $module) {
            $this->activateModule($tenant, $module, TenantModuleSource::Plan, includedInPlan: true);
        }

        // Snapshots auf der Subscription pflegen
        $subscription->setModulesSnapshot(array_values($planModuleKeys));
        $subscription->setLimitsSnapshot($plan->getLimitsJson());

        $this->em->flush();
    }

    public function activateModule(
        Tenant $tenant,
        Module $module,
        TenantModuleSource $source = TenantModuleSource::Manual,
        bool $includedInPlan = false,
        bool $isPaidAddon = false,
        ?\DateTimeImmutable $trialEndsAt = null,
    ): TenantModule {
        if (!$this->checkDependencies($module, $tenant)) {
            throw new \RuntimeException(sprintf(
                'Modul "%s" benötigt Module: %s',
                $module->getKey(),
                implode(', ', $module->getRequiresModuleKeys() ?? [])
            ));
        }

        $tm = $this->em->getRepository(TenantModule::class)->findOneBy([
            'tenant' => $tenant,
            'module' => $module,
        ]);

        if (!$tm) {
            $tm = (new TenantModule())
                ->setTenant($tenant)
                ->setModule($module);
        }

        $tm->setSource($source);
        $tm->setModuleStatus($trialEndsAt ? TenantModuleStatus::Trial : TenantModuleStatus::Active);
        $tm->setIsIncludedInPlan($includedInPlan);
        $tm->setIsPaidAddon($isPaidAddon);
        $tm->setIsEnabled(true);
        $tm->setActivatedAt(new \DateTimeImmutable());
        $tm->setDeactivatedAt(null);
        $tm->setCancelledAt(null);
        $tm->setTrialEndsAt($trialEndsAt);

        if ($isPaidAddon) {
            $tm->setMonthlyPriceNet($module->getMonthlyPriceNet());
            $tm->setYearlyPriceNet($module->getYearlyPriceNet());
            $tm->setSetupFeeNet($module->getSetupFeeNet());
            $tm->setCurrency($module->getCurrency());
        }

        $this->em->persist($tm);
        $this->logActivity($tenant, 'module.activated', $module, $source);

        return $tm;
    }

    public function deactivateModule(Tenant $tenant, Module $module): void
    {
        $tm = $this->em->getRepository(TenantModule::class)->findOneBy([
            'tenant' => $tenant,
            'module' => $module,
        ]);

        if (!$tm) {
            return;
        }

        if ($module->isCore()) {
            throw new \RuntimeException(sprintf('Core-Modul "%s" kann nicht deaktiviert werden.', $module->getKey()));
        }

        $tm->setModuleStatus(TenantModuleStatus::Cancelled);
        $tm->setIsEnabled(false);
        $tm->setDeactivatedAt(new \DateTimeImmutable());
        $tm->setCancelledAt(new \DateTimeImmutable());

        $this->em->persist($tm);
        $this->logActivity($tenant, 'module.deactivated', $module);
    }

    public function checkDependencies(Module $module, Tenant $tenant): bool
    {
        $required = $module->getRequiresModuleKeys() ?? [];
        if (empty($required)) {
            return true;
        }

        foreach ($required as $key) {
            $hasIt = $this->em->createQueryBuilder()
                ->select('COUNT(tm.id)')
                ->from(TenantModule::class, 'tm')
                ->join('tm.module', 'm')
                ->where('tm.tenant = :tenant')
                ->andWhere('m.key = :key')
                ->andWhere('tm.isEnabled = true')
                ->setParameter('tenant', $tenant)
                ->setParameter('key', $key)
                ->getQuery()
                ->getSingleScalarResult();

            if (!$hasIt) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param string[] $keys
     * @return Module[]
     */
    private function loadModulesByKeys(array $keys): array
    {
        if (empty($keys)) {
            return [];
        }
        return $this->em->getRepository(Module::class)->createQueryBuilder('m')
            ->where('m.key IN (:keys)')
            ->setParameter('keys', $keys)
            ->getQuery()
            ->getResult();
    }

    private function logActivity(Tenant $tenant, string $action, Module $module, ?TenantModuleSource $source = null): void
    {
        $log = (new ActivityLog())
            ->setTenant($tenant)
            ->setAction($action)
            ->setEntityType(Module::class)
            ->setEntityId((string) $module->getId())
            ->setContext([
                'moduleKey' => $module->getKey(),
                'source'    => $source?->value,
            ]);
        $this->em->persist($log);
    }
}

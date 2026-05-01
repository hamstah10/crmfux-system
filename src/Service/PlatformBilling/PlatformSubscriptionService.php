<?php

namespace App\Service\PlatformBilling;

use App\Entity\Core\ActivityLog;
use App\Entity\Core\Module;
use App\Entity\Core\TenantModule;
use App\Entity\Core\TenantSubscription;
use Doctrine\ORM\EntityManagerInterface;

class PlatformSubscriptionService
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function activateSubscription(TenantSubscription $subscription): void
    {
        $today = new \DateTimeImmutable('today');

        $subscription->setStatus('active');
        $subscription->setPaymentStatus('paid');

        if ($subscription->getCurrentPeriodStart() === null) {
            $subscription->setCurrentPeriodStart($today);
        }

        if ($subscription->getCurrentPeriodEnd() === null) {
            $subscription->setCurrentPeriodEnd($this->calculatePeriodEnd($subscription));
        }

        if ($subscription->getNextBillingAt() === null) {
            $subscription->setNextBillingAt($subscription->getCurrentPeriodEnd());
        }

        $this->syncModulesFromPlan($subscription);
        $this->log($subscription, 'subscription.activated');
        $this->em->flush();
    }

    public function cancelSubscription(TenantSubscription $subscription): void
    {
        $subscription->setStatus('cancelled');
        $subscription->setCancelledAt(new \DateTimeImmutable('today'));
        $subscription->setEndsAt($subscription->getCurrentPeriodEnd() ?? new \DateTimeImmutable('today'));
        $subscription->setPaymentStatus('cancelled');

        $this->log($subscription, 'subscription.cancelled');
        $this->em->flush();
    }

    public function markPastDue(TenantSubscription $subscription): void
    {
        $subscription->setStatus('past_due');
        $subscription->setPaymentStatus('past_due');
        $this->log($subscription, 'subscription.past_due');
        $this->em->flush();
    }

    public function syncModulesFromPlan(TenantSubscription $subscription): void
    {
        $tenant = $subscription->getTenant();
        $plan = $subscription->getPlan();

        if ($tenant === null || $plan === null) {
            return;
        }

        $moduleKeys = $plan->getIncludesJson()['modules'] ?? $plan->getIncludedModules();
        if (!is_array($moduleKeys)) {
            $moduleKeys = [];
        }

        foreach ($moduleKeys as $key) {
            if (!is_string($key) || $key === '') {
                continue;
            }

            $module = $this->em->getRepository(Module::class)->findOneBy(['key' => $key]);
            if (!$module instanceof Module) {
                continue;
            }

            $tenantModule = $this->em->getRepository(TenantModule::class)->findOneBy([
                'tenant' => $tenant,
                'module' => $module,
            ]);

            if (!$tenantModule instanceof TenantModule) {
                $tenantModule = new TenantModule();
                $tenantModule->setTenant($tenant);
                $tenantModule->setModule($module);
                $this->em->persist($tenantModule);
            }

            $tenantModule->setIsEnabled(true);
        }

        $this->log($subscription, 'subscription.modules_synced', ['modules' => $moduleKeys]);
        $this->em->flush();
    }

    public function advanceBillingPeriod(TenantSubscription $subscription): void
    {
        $currentEnd = $subscription->getCurrentPeriodEnd() ?? new \DateTimeImmutable('today');
        $nextStart = $currentEnd->modify('+1 day');

        $subscription->setCurrentPeriodStart($nextStart);
        $subscription->setCurrentPeriodEnd($this->calculatePeriodEnd($subscription, $nextStart));
        $subscription->setNextBillingAt($subscription->getCurrentPeriodEnd());
    }

    private function calculatePeriodEnd(TenantSubscription $subscription, ?\DateTimeImmutable $from = null): \DateTimeImmutable
    {
        $start = $from ?? $subscription->getCurrentPeriodStart() ?? new \DateTimeImmutable('today');

        if ($subscription->getBillingInterval() === 'yearly') {
            return $start->modify('+1 year -1 day');
        }

        return $start->modify('+1 month -1 day');
    }

    private function log(TenantSubscription $subscription, string $action, array $context = []): void
    {
        $log = new ActivityLog();
        $log->setTenant($subscription->getTenant());
        $log->setAction($action);
        $log->setEntityType('TenantSubscription');
        $log->setEntityId((string) $subscription->getId());
        $log->setContext($context);

        $this->em->persist($log);
    }
}

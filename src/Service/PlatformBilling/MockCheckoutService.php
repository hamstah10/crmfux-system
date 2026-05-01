<?php

namespace App\Service\PlatformBilling;

use App\Entity\Core\ActivityLog;
use App\Entity\Core\Module;
use App\Entity\Core\SubscriptionPlan;
use App\Entity\Core\Tenant;
use App\Entity\Core\TenantModule;
use App\Entity\Core\TenantSubscription;
use App\Entity\Core\User;
use App\Entity\PlatformBilling\PlatformAddon;
use App\Entity\PlatformBilling\PlatformInvoice;
use App\Entity\PlatformBilling\PlatformInvoiceItem;
use App\Entity\PlatformBilling\TenantAddon;
use App\Enum\TenantModuleSource;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Demo-/Mock-Checkout. Löst KEINE echten Zahlungen aus.
 * Aktiviert nur Module/Add-ons im System und legt optional eine Draft-Rechnung an.
 */
class MockCheckoutService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ModuleActivationService $activationService,
        private readonly PricingService $pricingService,
        private readonly AccountModuleOverviewService $overviewService,
    ) {}

    /** @return array<string, mixed> */
    public function prepareModuleCheckout(Tenant $tenant, Module $module): array
    {
        $subscription = $this->overviewService->getCurrentSubscription($tenant);
        $interval     = $subscription?->getBillingInterval() ?? 'monthly';
        $newPrice     = $this->pricingService->calculateModulePrice($module, $interval);

        $current = $subscription
            ? $this->pricingService->calculateSubscriptionTotal($subscription)->total
            : null;

        $newTotal = $current
            ? $current->add($newPrice)
            : $newPrice;

        $missing = $this->getMissingDependencies($tenant, $module);

        return [
            'subscription'  => $subscription,
            'module'        => $module,
            'interval'      => $interval,
            'modulePrice'   => $newPrice,
            'setupFee'      => (float) ($module->getSetupFeeNet() ?? 0),
            'currentTotal'  => $current,
            'newTotal'      => $newTotal,
            'missingDeps'   => $missing,
            'canBook'       => empty($missing) && $module->isBookable() && !$module->isComingSoon(),
        ];
    }

    public function confirmModuleCheckout(Tenant $tenant, Module $module, ?User $user = null): TenantModule
    {
        if (!$module->isBookable()) {
            throw new \RuntimeException('Dieses Modul ist nicht buchbar.');
        }
        if ($module->isComingSoon()) {
            throw new \RuntimeException('Dieses Modul ist bald verfügbar.');
        }

        $missing = $this->getMissingDependencies($tenant, $module);
        if (!empty($missing)) {
            throw new \RuntimeException('Bitte zuerst die benötigten Module aktivieren: ' . implode(', ', $missing));
        }

        $tenantModule = $this->activationService->activateModule(
            tenant:         $tenant,
            module:         $module,
            source:         TenantModuleSource::Addon,
            includedInPlan: false,
            isPaidAddon:    true,
        );

        $subscription = $this->overviewService->getCurrentSubscription($tenant);
        if ($subscription) {
            $this->pricingService->applyPriceToSubscription($subscription);
        }

        // Zusätzlich TenantAddon-Datensatz erzeugen/pflegen (Task-Anforderung)
        $this->ensureTenantAddonForModule($tenant, $module, $subscription);

        $draft = $this->createModuleDraftInvoice($tenant, $module, $subscription);

        $log = (new ActivityLog())
            ->setTenant($tenant)
            ->setUser($user)
            ->setAction('mock_checkout.module_activated')
            ->setEntityType(Module::class)
            ->setEntityId((string) $module->getId())
            ->setContext([
                'moduleKey' => $module->getKey(),
                'mode' => 'demo',
                'draftInvoiceId' => $draft?->getId(),
            ]);
        $this->em->persist($log);
        $this->em->flush();

        return $tenantModule;
    }

    /** @return array<string, mixed> */
    public function prepareAddonCheckout(Tenant $tenant, PlatformAddon $addon): array
    {
        $subscription = $this->overviewService->getCurrentSubscription($tenant);
        $interval     = $subscription?->getBillingInterval() ?? 'monthly';
        $addonPrice   = $this->pricingService->calculateAddonPrice($addon, 1, $interval);
        $current      = $subscription ? $this->pricingService->calculateSubscriptionTotal($subscription)->total : null;
        $newTotal     = $current ? $current->add($addonPrice) : $addonPrice;
        $missingDeps  = $this->getMissingAddonDependencies($tenant, $addon);

        return [
            'subscription' => $subscription,
            'addon' => $addon,
            'interval' => $interval,
            'modulePrice' => $addonPrice,
            'setupFee' => (float) ($addon->getSetupFeeNet() ?? 0),
            'currentTotal' => $current,
            'newTotal' => $newTotal,
            'missingDeps' => $missingDeps,
            'canBook' => $addon->isActive() && empty($missingDeps),
        ];
    }

    public function confirmAddonCheckout(Tenant $tenant, PlatformAddon $addon, ?User $user = null): TenantAddon
    {
        if (!$addon->isActive()) {
            throw new \RuntimeException('Dieses Add-on ist aktuell nicht aktiv.');
        }

        $missingDeps = $this->getMissingAddonDependencies($tenant, $addon);
        if (!empty($missingDeps)) {
            throw new \RuntimeException('Bitte zuerst die benötigten Module aktivieren: ' . implode(', ', $missingDeps));
        }

        $subscription = $this->overviewService->getCurrentSubscription($tenant);
        $interval = $subscription?->getBillingInterval() ?? 'monthly';
        $price = $this->pricingService->calculateAddonPrice($addon, 1, $interval);

        $tenantAddon = $this->em->getRepository(TenantAddon::class)->findOneBy([
            'tenant' => $tenant,
            'addon' => $addon,
            'status' => 'active',
        ]);

        if (!$tenantAddon instanceof TenantAddon) {
            $tenantAddon = (new TenantAddon())
                ->setTenant($tenant)
                ->setSubscription($subscription)
                ->setAddon($addon)
                ->setQuantity(1)
                ->setStatus('active')
                ->setStartsAt(new \DateTimeImmutable('today'));
            $this->em->persist($tenantAddon);
        }

        $tenantAddon
            ->setUnitPriceNet(number_format($price->net, 2, '.', ''))
            ->setTotalPriceNet(number_format($price->net, 2, '.', ''))
            ->setTaxRate($addon->getTaxRate())
            ->setTotalGross(number_format($price->gross, 2, '.', ''))
            ->setCurrency($addon->getCurrency());

        $log = (new ActivityLog())
            ->setTenant($tenant)
            ->setUser($user)
            ->setAction('mock_checkout.addon_activated')
            ->setEntityType(PlatformAddon::class)
            ->setEntityId((string) $addon->getId())
            ->setContext([
                'addonKey' => $addon->getAddonKey(),
                'mode' => 'demo',
            ]);
        $this->em->persist($log);
        $this->em->flush();

        return $tenantAddon;
    }

    /** @return array<string, mixed> */
    public function preparePlanCheckout(Tenant $tenant, SubscriptionPlan $plan): array
    {
        $subscription = $this->overviewService->getCurrentSubscription($tenant);
        $interval     = $subscription?->getBillingInterval() ?? 'monthly';
        $currentPlan  = $subscription?->getPlan();

        $newPrice = $this->pricingService->calculatePlanPrice($plan, $interval);
        $currentTotal = $subscription
            ? $this->pricingService->calculateSubscriptionTotal($subscription)->total
            : null;

        $oldKeys = $currentPlan?->getIncludedModuleKeys() ?? [];
        $newKeys = $plan->getIncludedModuleKeys();
        $addedKeys = array_values(array_diff($newKeys, $oldKeys));

        $newModules = [];
        if (!empty($addedKeys)) {
            $newModules = $this->em->getRepository(Module::class)->createQueryBuilder('m')
                ->where('m.key IN (:keys)')
                ->setParameter('keys', $addedKeys)
                ->getQuery()->getResult();
        }

        return [
            'subscription' => $subscription,
            'currentPlan'  => $currentPlan,
            'newPlan'      => $plan,
            'interval'     => $interval,
            'newPrice'     => $newPrice,
            'currentTotal' => $currentTotal,
            'newModules'   => $newModules,
            'oldLimits'    => $currentPlan?->getLimitsJson() ?? [],
            'newLimits'    => $plan->getLimitsJson() ?? [],
            'setupFee'     => (float) ($plan->getSetupFeeNet() ?? 0),
        ];
    }

    public function confirmPlanCheckout(Tenant $tenant, SubscriptionPlan $plan, ?User $user = null): TenantSubscription
    {
        $subscription = $this->overviewService->getCurrentSubscription($tenant);
        if (!$subscription) {
            throw new \RuntimeException('Es gibt kein aktives Abonnement für diesen Tenant.');
        }

        $subscription->setPlan($plan);
        $subscription->setModulesSnapshot($plan->getIncludedModuleKeys());
        $subscription->setLimitsSnapshot($plan->getLimitsJson());

        $this->activationService->syncModulesFromSubscription($subscription);
        $this->pricingService->applyPriceToSubscription($subscription);

        $draft = $this->createPlanDraftInvoice($tenant, $plan, $subscription);

        $log = (new ActivityLog())
            ->setTenant($tenant)
            ->setUser($user)
            ->setAction('mock_checkout.plan_changed')
            ->setEntityType(SubscriptionPlan::class)
            ->setEntityId((string) $plan->getId())
            ->setContext([
                'planKey' => $plan->getKey(),
                'mode' => 'demo',
                'draftInvoiceId' => $draft?->getId(),
            ]);
        $this->em->persist($log);
        $this->em->flush();

        return $subscription;
    }

    private function createModuleDraftInvoice(Tenant $tenant, Module $module, ?TenantSubscription $subscription): ?PlatformInvoice
    {
        $monthly = (float) ($module->getMonthlyPriceNet() ?? 0);
        $setup   = (float) ($module->getSetupFeeNet() ?? 0);
        if ($monthly <= 0 && $setup <= 0) {
            return null;
        }

        $invoice = $this->createDraftInvoiceShell($tenant, $subscription, $module->getCurrency(), $module->getTaxRate());
        $month = (new \DateTimeImmutable('first day of this month'))->format('F Y');

        if ($monthly > 0) {
            $invoice->addItem($this->buildItem(
                title: sprintf('%s Add-on — %s', $module->getName(), $month),
                description: $module->getShortDescription(),
                unitPriceNet: $monthly,
                taxRate: (float) $module->getTaxRate(),
            ));
        }

        if ($setup > 0) {
            $invoice->addItem($this->buildItem(
                title: sprintf('Setup-Gebühr %s', $module->getName()),
                description: 'Einmalige Einrichtung',
                unitPriceNet: $setup,
                taxRate: (float) $module->getTaxRate(),
            ));
        }

        $invoice->recalculateTotals();
        $this->em->persist($invoice);

        return $invoice;
    }

    private function createPlanDraftInvoice(Tenant $tenant, SubscriptionPlan $plan, TenantSubscription $subscription): ?PlatformInvoice
    {
        $interval   = $subscription->getBillingInterval();
        $base       = $this->pricingService->calculatePlanPrice($plan, $interval);
        $setup      = (float) ($plan->getSetupFeeNet() ?? 0);

        if ($base->net <= 0 && $setup <= 0) {
            return null;
        }

        $invoice = $this->createDraftInvoiceShell($tenant, $subscription, $plan->getCurrency(), $plan->getTaxRate());
        $period  = (new \DateTimeImmutable('first day of this month'))->format('F Y');

        if ($base->net > 0) {
            $invoice->addItem($this->buildItem(
                title: sprintf('TuningFlow %s Paket — %s', $plan->getName(), $period),
                description: $plan->getDescription(),
                unitPriceNet: $base->net,
                taxRate: (float) $plan->getTaxRate(),
            ));
        }

        if ($setup > 0) {
            $invoice->addItem($this->buildItem(
                title: sprintf('Setup-Gebühr %s Paket', $plan->getName()),
                description: 'Einmalige Einrichtung beim Paketwechsel',
                unitPriceNet: $setup,
                taxRate: (float) $plan->getTaxRate(),
            ));
        }

        $invoice->recalculateTotals();
        $this->em->persist($invoice);

        return $invoice;
    }

    private function createDraftInvoiceShell(Tenant $tenant, ?TenantSubscription $subscription, string $currency, string $taxRate): PlatformInvoice
    {
        return (new PlatformInvoice())
            ->setTenant($tenant)
            ->setSubscription($subscription)
            ->setStatus('draft')
            ->setPaymentStatus('open')
            ->setProvider('internal')
            ->setInvoiceDate(new \DateTimeImmutable())
            ->setCurrency($currency)
            ->setTaxRate($taxRate)
            ->setNotes('Demo-Checkout — keine echte Zahlung ausgelöst.');
    }

    private function buildItem(string $title, ?string $description, float $unitPriceNet, float $taxRate): PlatformInvoiceItem
    {
        $item = (new PlatformInvoiceItem())
            ->setTitle($title)
            ->setDescription($description)
            ->setQuantity('1.00')
            ->setUnitPriceNet(number_format($unitPriceNet, 2, '.', ''))
            ->setTaxRate(number_format($taxRate, 2, '.', ''));

        $item->calculateTotals();
        return $item;
    }

    /** @return string[] */
    private function getMissingDependencies(Tenant $tenant, Module $module): array
    {
        $required = $module->getRequiresModuleKeys() ?? [];
        if (empty($required)) {
            return [];
        }

        $activeKeys = [];
        foreach ($this->em->getRepository(TenantModule::class)->findBy(['tenant' => $tenant]) as $tm) {
            if ($tm->isEnabled()) {
                $activeKeys[$tm->getModule()?->getKey()] = true;
            }
        }

        $missing = [];
        foreach ($required as $key) {
            if (!isset($activeKeys[$key])) {
                $missing[] = $key;
            }
        }

        return $missing;
    }

    private function ensureTenantAddonForModule(Tenant $tenant, Module $module, ?TenantSubscription $subscription): void
    {
        $addon = $this->em->getRepository(PlatformAddon::class)->findOneBy(['addonKey' => $module->getKey()]);

        if (!$addon instanceof PlatformAddon) {
            $addon = (new PlatformAddon())
                ->setAddonKey($module->getKey())
                ->setName($module->getName())
                ->setDescription($module->getShortDescription() ?: $module->getDescription())
                ->setCategory($module->getCategory()?->value)
                ->setMonthlyPriceNet($module->getMonthlyPriceNet())
                ->setYearlyPriceNet($module->getYearlyPriceNet())
                ->setSetupFeeNet($module->getSetupFeeNet())
                ->setTaxRate($module->getTaxRate())
                ->setCurrency($module->getCurrency())
                ->setRequiresModuleKeys($module->getRequiresModuleKeys())
                ->setIsActive(true);
            $this->em->persist($addon);
        }

        $existing = $this->em->getRepository(TenantAddon::class)->findOneBy([
            'tenant' => $tenant,
            'addon' => $addon,
            'status' => 'active',
        ]);

        if ($existing instanceof TenantAddon) {
            return;
        }

        $monthly = (float) ($module->getMonthlyPriceNet() ?? 0);
        $taxRate = (float) $module->getTaxRate();
        $gross = $monthly + ($monthly * $taxRate / 100);

        $tenantAddon = (new TenantAddon())
            ->setTenant($tenant)
            ->setSubscription($subscription)
            ->setAddon($addon)
            ->setQuantity(1)
            ->setStatus('active')
            ->setUnitPriceNet(number_format($monthly, 2, '.', ''))
            ->setTotalPriceNet(number_format($monthly, 2, '.', ''))
            ->setTaxRate($module->getTaxRate())
            ->setTotalGross(number_format($gross, 2, '.', ''))
            ->setCurrency($module->getCurrency())
            ->setStartsAt(new \DateTimeImmutable('today'));

        $this->em->persist($tenantAddon);
    }

    /** @return string[] */
    private function getMissingAddonDependencies(Tenant $tenant, PlatformAddon $addon): array
    {
        $required = $addon->getRequiresModuleKeys() ?? [];
        if (empty($required)) {
            return [];
        }

        $activeKeys = [];
        foreach ($this->em->getRepository(TenantModule::class)->findBy(['tenant' => $tenant]) as $tm) {
            if ($tm->isEnabled()) {
                $activeKeys[$tm->getModule()?->getKey()] = true;
            }
        }

        $missing = [];
        foreach ($required as $key) {
            if (!isset($activeKeys[$key])) {
                $missing[] = $key;
            }
        }

        return $missing;
    }
}

<?php

namespace App\Service\PlatformBilling;

use App\Dto\PlatformBilling\MoneyDto;
use App\Dto\PlatformBilling\SubscriptionPriceDto;
use App\Entity\Core\Module;
use App\Entity\Core\SubscriptionPlan;
use App\Entity\Core\TenantSubscription;
use App\Entity\PlatformBilling\PlatformAddon;
use Doctrine\ORM\EntityManagerInterface;

class PricingService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    public function calculatePlanPrice(SubscriptionPlan $plan, string $interval): MoneyDto
    {
        $taxRate = (float) $plan->getTaxRate();
        $net     = $this->resolvePlanNet($plan, $interval);
        return MoneyDto::fromNet($net, $taxRate, $plan->getCurrency());
    }

    public function calculateModulePrice(Module $module, string $interval): MoneyDto
    {
        $taxRate = (float) $module->getTaxRate();
        $net     = $interval === 'yearly'
            ? ((float) ($module->getYearlyPriceNet() ?? $this->fallbackYearly((float) $module->getMonthlyPriceNet())))
            : (float) ($module->getMonthlyPriceNet() ?? 0.0);
        return MoneyDto::fromNet($net, $taxRate, $module->getCurrency());
    }

    public function calculateAddonPrice(PlatformAddon $addon, int $quantity, string $interval): MoneyDto
    {
        $taxRate = (float) $addon->getTaxRate();
        $unit    = $this->resolveAddonUnitNet($addon, $interval);
        $net     = round($unit * max(1, $quantity), 2);
        return MoneyDto::fromNet($net, $taxRate, $addon->getCurrency());
    }

    public function calculateSubscriptionTotal(TenantSubscription $subscription): SubscriptionPriceDto
    {
        $plan     = $subscription->getPlan();
        $interval = $subscription->getBillingInterval();
        $currency = $subscription->getCurrency();

        $base = $this->calculatePlanPrice($plan, $interval);

        $addonBreakdown = [];
        $addonsTotal    = MoneyDto::zero($currency);

        foreach ($subscription->getTenant()->getTenantModules() as $tm) {
            if (!$tm->isPaidAddon() || !$tm->getModuleStatus()?->isEnabled()) {
                continue;
            }
            $module  = $tm->getModule();
            $price   = $this->calculateModulePrice($module, $interval);
            $addonBreakdown[$module->getKey()] = $price;
            $addonsTotal = $addonsTotal->add($price);
        }

        $discount = MoneyDto::zero($currency);
        $total    = $base->add($addonsTotal);

        return new SubscriptionPriceDto(
            basePlan:       $base,
            addons:         $addonsTotal,
            discount:       $discount,
            total:          $total,
            currency:       $currency,
            interval:       $interval,
            addonBreakdown: $addonBreakdown,
        );
    }

    public function applyPriceToSubscription(TenantSubscription $subscription): void
    {
        $dto = $this->calculateSubscriptionTotal($subscription);

        $subscription->setBasePriceNet((string) $dto->basePlan->net);
        $subscription->setAddonsPriceNet((string) $dto->addons->net);
        $subscription->setDiscountNet((string) $dto->discount->net);
        $subscription->setTaxAmount((string) $dto->total->tax);
        $subscription->setTotalGross((string) $dto->total->gross);

        // keep legacy fields in sync
        $subscription->setPriceNet((string) $dto->total->net);
        $subscription->setPriceGross((string) $dto->total->gross);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function resolvePlanNet(SubscriptionPlan $plan, string $interval): float
    {
        if ($interval === 'yearly') {
            return (float) ($plan->getYearlyPriceNet()
                ?? $this->fallbackYearly((float) ($plan->getMonthlyPriceNet() ?? 0)));
        }
        return (float) ($plan->getMonthlyPriceNet() ?? 0);
    }

    private function resolveAddonUnitNet(PlatformAddon $addon, string $interval): float
    {
        return match ($interval) {
            'yearly' => (float) ($addon->getYearlyPriceNet()
                ?? $this->fallbackYearly((float) ($addon->getMonthlyPriceNet() ?? 0))),
            default  => (float) ($addon->getMonthlyPriceNet()
                ?? $addon->getOneTimePriceNet()
                ?? 0.0),
        };
    }

    private function fallbackYearly(float $monthly): float
    {
        return round($monthly * 10, 2); // 2 months free
    }
}

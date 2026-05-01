<?php

namespace App\Service\PlatformBilling;

use App\Entity\Core\ActivityLog;
use App\Entity\Core\SubscriptionPlan;
use App\Entity\Core\Tenant;
use App\Entity\Core\TenantModule;
use App\Entity\Core\TenantSubscription;
use App\Entity\PlatformBilling\PlatformBillingSettings;
use App\Entity\PlatformBilling\PlatformInvoice;
use App\Entity\PlatformBilling\PlatformInvoiceItem;
use Doctrine\ORM\EntityManagerInterface;

class PlatformInvoiceService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PlatformInvoiceNumberService $numberService,
        private readonly PricingService $pricingService,
    ) {
    }

    public function createInvoiceForSubscription(TenantSubscription $subscription): PlatformInvoice
    {
        $tenant = $subscription->getTenant();
        $plan = $subscription->getPlan();

        if (!$tenant instanceof Tenant || !$plan instanceof SubscriptionPlan) {
            throw new \RuntimeException('Subscription muss Tenant und Plan enthalten.');
        }

        $invoice = new PlatformInvoice();
        $invoice->setTenant($tenant);
        $invoice->setSubscription($subscription);
        $invoice->setStatus('created');
        $invoice->setPaymentStatus('open');
        $invoice->setCurrency($subscription->getCurrency());
        $invoice->setInvoiceDate(new \DateTimeImmutable('today'));

        $settings = $this->em->getRepository(PlatformBillingSettings::class)->findOneBy([]);
        $dueDays = $settings?->getDefaultPaymentDueDays() ?? 7;
        $invoice->setDueDate(new \DateTimeImmutable('+' . $dueDays . ' days'));

        $invoice->setCustomerSnapshot($this->buildCustomerSnapshot($tenant));

        $priceDto = $this->pricingService->calculateSubscriptionTotal($subscription);

        $planItem = new PlatformInvoiceItem();
        $planItem->setTitle($this->buildPlanItemTitle($plan, $subscription));
        $planItem->setDescription($this->buildPlanItemDescription($subscription));
        $planItem->setQuantity('1.00');
        $planItem->setUnitPriceNet(number_format($priceDto->basePlan->net, 2, '.', ''));
        $planItem->setTaxRate($subscription->getTaxRate());
        $planItem->setPeriodStart($subscription->getCurrentPeriodStart());
        $planItem->setPeriodEnd($subscription->getCurrentPeriodEnd());
        $planItem->calculateTotals();
        $invoice->addItem($planItem);
        $this->em->persist($planItem);

        foreach ($tenant->getTenantModules() as $tenantModule) {
            if (!$tenantModule instanceof TenantModule || !$tenantModule->isPaidAddon() || !$tenantModule->isEnabled()) {
                continue;
            }

            $module = $tenantModule->getModule();
            if ($module === null) {
                continue;
            }

            $price = $this->pricingService->calculateModulePrice($module, $subscription->getBillingInterval());
            if ($price->net <= 0) {
                continue;
            }

            $addonItem = new PlatformInvoiceItem();
            $addonItem->setTitle('Add-on: ' . $module->getName());
            $addonItem->setDescription($module->getShortDescription() ?: 'Zusätzlich gebuchtes Modul.');
            $addonItem->setQuantity('1.00');
            $addonItem->setUnitPriceNet(number_format($price->net, 2, '.', ''));
            $addonItem->setTaxRate(number_format((float) $module->getTaxRate(), 2, '.', ''));
            $addonItem->setPeriodStart($subscription->getCurrentPeriodStart());
            $addonItem->setPeriodEnd($subscription->getCurrentPeriodEnd());
            $addonItem->calculateTotals();
            $invoice->addItem($addonItem);
            $this->em->persist($addonItem);
        }

        $invoice->setInvoiceNumber($this->numberService->generateNextNumber());
        $invoice->recalculateTotals();

        $this->em->persist($invoice);

        $this->log($tenant, 'platform_invoice.created', [
            'invoiceNumber' => $invoice->getInvoiceNumber(),
            'subscriptionId' => $subscription->getId(),
        ]);

        $this->em->flush();

        return $invoice;
    }

    /**
     * @param list<array{title:string,description?:string,quantity?:numeric-string|string|int|float,unitPriceNet:numeric-string|string|int|float,taxRate?:numeric-string|string|int|float,periodStart?:\DateTimeImmutable,periodEnd?:\DateTimeImmutable}> $items
     */
    public function createManualInvoice(Tenant $tenant, array $items): PlatformInvoice
    {
        $invoice = new PlatformInvoice();
        $invoice->setTenant($tenant);
        $invoice->setStatus('created');
        $invoice->setPaymentStatus('open');
        $invoice->setInvoiceDate(new \DateTimeImmutable('today'));
        $invoice->setInvoiceNumber($this->numberService->generateNextNumber());
        $invoice->setCustomerSnapshot($this->buildCustomerSnapshot($tenant));

        $settings = $this->em->getRepository(PlatformBillingSettings::class)->findOneBy([]);
        $invoice->setCurrency($settings?->getDefaultCurrency() ?? 'EUR');
        $invoice->setDueDate(new \DateTimeImmutable('+' . ($settings?->getDefaultPaymentDueDays() ?? 7) . ' days'));

        $position = 1;
        foreach ($items as $itemData) {
            $item = new PlatformInvoiceItem();
            $item->setTitle((string) ($itemData['title'] ?? 'Position ' . $position));
            $item->setDescription(isset($itemData['description']) ? (string) $itemData['description'] : null);
            $item->setQuantity(number_format((float) ($itemData['quantity'] ?? 1), 2, '.', ''));
            $item->setUnitPriceNet(number_format((float) ($itemData['unitPriceNet'] ?? 0), 2, '.', ''));
            $item->setTaxRate(number_format((float) ($itemData['taxRate'] ?? ($settings?->getDefaultVatRate() ?? 19)), 2, '.', ''));
            $item->setPeriodStart($itemData['periodStart'] ?? null);
            $item->setPeriodEnd($itemData['periodEnd'] ?? null);
            $item->setSortOrder($position++);
            $item->calculateTotals();

            $invoice->addItem($item);
            $this->em->persist($item);
        }

        $invoice->recalculateTotals();
        $this->em->persist($invoice);

        $this->log($tenant, 'platform_invoice.created_manual', [
            'invoiceNumber' => $invoice->getInvoiceNumber(),
        ]);

        $this->em->flush();

        return $invoice;
    }

    public function calculateTotals(PlatformInvoice $invoice): void
    {
        $invoice->recalculateTotals();
        $this->em->flush();
    }

    public function markAsPaid(PlatformInvoice $invoice): void
    {
        $invoice->setStatus('paid');
        $invoice->setPaymentStatus('paid');
        $invoice->setPaidAt(new \DateTimeImmutable());

        if ($invoice->getSubscription() instanceof TenantSubscription) {
            $invoice->getSubscription()->setPaymentStatus('paid');
            if ($invoice->getSubscription()->getStatus() === 'past_due') {
                $invoice->getSubscription()->setStatus('active');
            }
        }

        $this->log($invoice->getTenant(), 'platform_invoice.paid', ['invoiceNumber' => $invoice->getInvoiceNumber()]);
        $this->em->flush();
    }

    public function cancelInvoice(PlatformInvoice $invoice): void
    {
        $invoice->setStatus('cancelled');
        $invoice->setPaymentStatus('cancelled');
        $invoice->setCancelledAt(new \DateTimeImmutable());

        $this->log($invoice->getTenant(), 'platform_invoice.cancelled', ['invoiceNumber' => $invoice->getInvoiceNumber()]);
        $this->em->flush();
    }

    private function buildPlanItemTitle(SubscriptionPlan $plan, TenantSubscription $subscription): string
    {
        $month = ($subscription->getCurrentPeriodStart() ?? new \DateTimeImmutable('today'))->format('F Y');
        return sprintf('TuningFlow %s Paket - %s', $plan->getName(), $month);
    }

    private function buildPlanItemDescription(TenantSubscription $subscription): string
    {
        $start = $subscription->getCurrentPeriodStart()?->format('d.m.Y');
        $end = $subscription->getCurrentPeriodEnd()?->format('d.m.Y');

        if ($start !== null && $end !== null) {
            return sprintf('Nutzung im Zeitraum %s bis %s.', $start, $end);
        }

        return 'Nutzung des gebuchten TuningFlow SaaS-Pakets.';
    }

    private function buildCustomerSnapshot(Tenant $tenant): array
    {
        return [
            'name' => $tenant->getCompanyName() ?? $tenant->getName(),
            'legalName' => $tenant->getLegalName(),
            'tradeName' => $tenant->getTradeName(),
            'email' => $tenant->getEmail(),
            'phone' => $tenant->getPhone(),
            'address' => [
                'street' => $tenant->getStreet(),
                'houseNumber' => $tenant->getHouseNumber(),
                'postalCode' => $tenant->getPostalCode(),
                'city' => $tenant->getCity(),
                'country' => $tenant->getCountry(),
            ],
            'tax' => [
                'taxNumber' => $tenant->getTaxNumber(),
                'vatId' => $tenant->getVatId(),
            ],
        ];
    }

    private function log(?Tenant $tenant, string $action, array $context = []): void
    {
        $log = new ActivityLog();
        $log->setTenant($tenant);
        $log->setAction($action);
        $log->setEntityType('PlatformInvoice');
        $log->setContext($context);

        $this->em->persist($log);
    }
}

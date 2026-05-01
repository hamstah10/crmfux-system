<?php

namespace App\Entity\Core;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'tenant_subscriptions')]
#[ORM\HasLifecycleCallbacks]
class TenantSubscription
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class, inversedBy: 'subscriptions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: SubscriptionPlan::class, inversedBy: 'subscriptions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?SubscriptionPlan $plan = null;

    #[ORM\Column(length: 20)]
    private string $status = 'trial';

    #[ORM\Column(length: 20)]
    private string $billingInterval = 'monthly';

    #[ORM\Column(length: 20)]
    private string $paymentStatus = 'open';

    // ── Period ────────────────────────────────────────────────────────────────

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $currentPeriodStart = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $currentPeriodEnd = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $trialEndsAt = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $cancelledAt = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $endsAt = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $nextBillingAt = null;

    // ── Price breakdown ───────────────────────────────────────────────────────

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $basePriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $addonsPriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $discountNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $taxAmount = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $totalGross = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
    private string $taxRate = '19.00';

    #[ORM\Column(length: 3)]
    private string $currency = 'EUR';

    // ── Snapshots (immutable at booking time) ─────────────────────────────────

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $modulesSnapshot = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $addonsSnapshot = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $limitsSnapshot = null;

    // ── Legacy price fields ───────────────────────────────────────────────────

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $priceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $priceGross = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $tenant): static { $this->tenant = $tenant; return $this; }

    public function getPlan(): ?SubscriptionPlan { return $this->plan; }
    public function setPlan(?SubscriptionPlan $plan): static { $this->plan = $plan; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getBillingInterval(): string { return $this->billingInterval; }
    public function setBillingInterval(string $billingInterval): static { $this->billingInterval = $billingInterval; return $this; }

    public function getPaymentStatus(): string { return $this->paymentStatus; }
    public function setPaymentStatus(string $paymentStatus): static { $this->paymentStatus = $paymentStatus; return $this; }

    public function getCurrentPeriodStart(): ?\DateTimeImmutable { return $this->currentPeriodStart; }
    public function setCurrentPeriodStart(?\DateTimeImmutable $v): static { $this->currentPeriodStart = $v; return $this; }

    public function getCurrentPeriodEnd(): ?\DateTimeImmutable { return $this->currentPeriodEnd; }
    public function setCurrentPeriodEnd(?\DateTimeImmutable $v): static { $this->currentPeriodEnd = $v; return $this; }

    public function getTrialEndsAt(): ?\DateTimeImmutable { return $this->trialEndsAt; }
    public function setTrialEndsAt(?\DateTimeImmutable $v): static { $this->trialEndsAt = $v; return $this; }

    public function getCancelledAt(): ?\DateTimeImmutable { return $this->cancelledAt; }
    public function setCancelledAt(?\DateTimeImmutable $v): static { $this->cancelledAt = $v; return $this; }

    public function getEndsAt(): ?\DateTimeImmutable { return $this->endsAt; }
    public function setEndsAt(?\DateTimeImmutable $v): static { $this->endsAt = $v; return $this; }

    public function getNextBillingAt(): ?\DateTimeImmutable { return $this->nextBillingAt; }
    public function setNextBillingAt(?\DateTimeImmutable $v): static { $this->nextBillingAt = $v; return $this; }

    public function getBasePriceNet(): ?string { return $this->basePriceNet; }
    public function setBasePriceNet(?string $v): static { $this->basePriceNet = $v; return $this; }

    public function getAddonsPriceNet(): ?string { return $this->addonsPriceNet; }
    public function setAddonsPriceNet(?string $v): static { $this->addonsPriceNet = $v; return $this; }

    public function getDiscountNet(): ?string { return $this->discountNet; }
    public function setDiscountNet(?string $v): static { $this->discountNet = $v; return $this; }

    public function getTaxAmount(): ?string { return $this->taxAmount; }
    public function setTaxAmount(?string $v): static { $this->taxAmount = $v; return $this; }

    public function getTotalGross(): ?string { return $this->totalGross; }
    public function setTotalGross(?string $v): static { $this->totalGross = $v; return $this; }

    public function getTaxRate(): string { return $this->taxRate; }
    public function setTaxRate(string $taxRate): static { $this->taxRate = $taxRate; return $this; }

    public function getCurrency(): string { return $this->currency; }
    public function setCurrency(string $currency): static { $this->currency = $currency; return $this; }

    public function getModulesSnapshot(): ?array { return $this->modulesSnapshot; }
    public function setModulesSnapshot(?array $v): static { $this->modulesSnapshot = $v; return $this; }

    public function getAddonsSnapshot(): ?array { return $this->addonsSnapshot; }
    public function setAddonsSnapshot(?array $v): static { $this->addonsSnapshot = $v; return $this; }

    public function getLimitsSnapshot(): ?array { return $this->limitsSnapshot; }
    public function setLimitsSnapshot(?array $v): static { $this->limitsSnapshot = $v; return $this; }

    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): static { $this->notes = $notes; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'trial'], true)
            && ($this->endsAt === null || $this->endsAt >= new \DateTimeImmutable('today'));
    }

    // ── Legacy compat ─────────────────────────────────────────────────────────

    public function getPriceNet(): ?string { return $this->priceNet ?? $this->basePriceNet; }
    public function setPriceNet(?string $v): static { $this->priceNet = $v; $this->basePriceNet ??= $v; return $this; }

    public function getPriceGross(): ?string { return $this->priceGross ?? $this->totalGross; }
    public function setPriceGross(?string $v): static { $this->priceGross = $v; $this->totalGross ??= $v; return $this; }

    public function getStartDate(): \DateTimeImmutable { return $this->currentPeriodStart ?? $this->createdAt; }
    public function setStartDate(\DateTimeImmutable $v): static { $this->currentPeriodStart = $v; return $this; }

    public function getEndDate(): ?\DateTimeImmutable { return $this->endsAt; }
    public function setEndDate(?\DateTimeImmutable $v): static { $this->endsAt = $v; return $this; }

    public function __toString(): string
    {
        $tenant = $this->tenant?->getName() ?? '?';
        $plan   = $this->plan?->getName() ?? '?';
        $period = ($this->currentPeriodStart ?? $this->createdAt)->format('m/Y');
        return sprintf('%s – %s (%s, %s)', $tenant, $plan, $this->status, $period);
    }
}

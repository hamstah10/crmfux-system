<?php

namespace App\Entity\Core;

use App\Enum\TenantModuleSource;
use App\Enum\TenantModuleStatus;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'tenant_modules')]
#[ORM\UniqueConstraint(columns: ['tenant_id', 'module_id'])]
#[ORM\HasLifecycleCallbacks]
class TenantModule
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class, inversedBy: 'tenantModules')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: Module::class, inversedBy: 'tenantModules')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Module $module = null;

    // ── Source & Status ───────────────────────────────────────────────────────

    #[ORM\Column(length: 20, nullable: true, enumType: TenantModuleSource::class)]
    private ?TenantModuleSource $source = TenantModuleSource::Manual;

    #[ORM\Column(length: 20, nullable: true, enumType: TenantModuleStatus::class)]
    private ?TenantModuleStatus $moduleStatus = TenantModuleStatus::Active;

    #[ORM\Column(type: 'boolean')]
    private bool $isIncludedInPlan = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isPaidAddon = false;

    // ── Pricing snapshot ──────────────────────────────────────────────────────

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $monthlyPriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $yearlyPriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $setupFeeNet = null;

    #[ORM\Column(length: 3)]
    private string $currency = 'EUR';

    // ── Limits & Settings ─────────────────────────────────────────────────────

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $limitsJson = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $settingsJson = null;

    // ── Timestamps ────────────────────────────────────────────────────────────

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $activatedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $deactivatedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $trialEndsAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $cancelledAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    // ── Legacy compat ─────────────────────────────────────────────────────────

    #[ORM\Column(type: 'boolean')]
    private bool $isEnabled = true;

    public function __construct()
    {
        $this->createdAt   = new \DateTimeImmutable();
        $this->activatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $tenant): static { $this->tenant = $tenant; return $this; }

    public function getModule(): ?Module { return $this->module; }
    public function setModule(?Module $module): static { $this->module = $module; return $this; }

    public function getSource(): ?TenantModuleSource { return $this->source; }
    public function setSource(?TenantModuleSource $v): static { $this->source = $v; return $this; }

    public function getModuleStatus(): ?TenantModuleStatus { return $this->moduleStatus; }
    public function setModuleStatus(?TenantModuleStatus $v): static
    {
        $this->moduleStatus = $v;
        $this->isEnabled = $v?->isEnabled() ?? false;
        return $this;
    }

    public function isIncludedInPlan(): bool { return $this->isIncludedInPlan; }
    public function setIsIncludedInPlan(bool $v): static { $this->isIncludedInPlan = $v; return $this; }

    public function isPaidAddon(): bool { return $this->isPaidAddon; }
    public function setIsPaidAddon(bool $v): static { $this->isPaidAddon = $v; return $this; }

    public function getMonthlyPriceNet(): ?string { return $this->monthlyPriceNet; }
    public function setMonthlyPriceNet(?string $v): static { $this->monthlyPriceNet = $v; return $this; }

    public function getYearlyPriceNet(): ?string { return $this->yearlyPriceNet; }
    public function setYearlyPriceNet(?string $v): static { $this->yearlyPriceNet = $v; return $this; }

    public function getSetupFeeNet(): ?string { return $this->setupFeeNet; }
    public function setSetupFeeNet(?string $v): static { $this->setupFeeNet = $v; return $this; }

    public function getCurrency(): string { return $this->currency; }
    public function setCurrency(string $v): static { $this->currency = $v; return $this; }

    public function getLimitsJson(): ?array { return $this->limitsJson; }
    public function setLimitsJson(?array $v): static { $this->limitsJson = $v; return $this; }

    public function getSettingsJson(): ?array { return $this->settingsJson; }
    public function setSettingsJson(?array $v): static { $this->settingsJson = $v; return $this; }

    public function getActivatedAt(): ?\DateTimeImmutable { return $this->activatedAt; }
    public function setActivatedAt(?\DateTimeImmutable $v): static { $this->activatedAt = $v; return $this; }

    public function getDeactivatedAt(): ?\DateTimeImmutable { return $this->deactivatedAt; }
    public function setDeactivatedAt(?\DateTimeImmutable $v): static { $this->deactivatedAt = $v; return $this; }

    public function getTrialEndsAt(): ?\DateTimeImmutable { return $this->trialEndsAt; }
    public function setTrialEndsAt(?\DateTimeImmutable $v): static { $this->trialEndsAt = $v; return $this; }

    public function getCancelledAt(): ?\DateTimeImmutable { return $this->cancelledAt; }
    public function setCancelledAt(?\DateTimeImmutable $v): static { $this->cancelledAt = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    // ── Legacy compat ─────────────────────────────────────────────────────────

    public function isEnabled(): bool { return $this->isEnabled; }
    public function setIsEnabled(bool $isEnabled): static
    {
        $this->isEnabled     = $isEnabled;
        $this->moduleStatus  = $isEnabled ? TenantModuleStatus::Active : TenantModuleStatus::Inactive;
        return $this;
    }

    public function getEnabledAt(): \DateTimeImmutable
    {
        return $this->activatedAt ?? $this->createdAt;
    }
}

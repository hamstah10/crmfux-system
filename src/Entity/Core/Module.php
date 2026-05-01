<?php

namespace App\Entity\Core;

use App\Enum\ModuleCategory;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'modules')]
#[ORM\HasLifecycleCallbacks]
class Module
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'module_key', length: 100, unique: true)]
    private string $key = '';

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $shortDescription = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 50, nullable: true, enumType: ModuleCategory::class)]
    private ?ModuleCategory $category = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $icon = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $color = null;

    // ── Flags ──────────────────────────────────────────────────────────────────

    #[ORM\Column(type: 'boolean')]
    private bool $isCore = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive = true;

    #[ORM\Column(type: 'boolean')]
    private bool $isPublic = true;

    #[ORM\Column(type: 'boolean')]
    private bool $isBookable = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isAddon = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isComingSoon = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isBeta = false;

    // ── Dependencies ──────────────────────────────────────────────────────────

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $requiresModuleKeys = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $conflictsWithModuleKeys = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $defaultIncludedInPlans = null;

    // ── Pricing ───────────────────────────────────────────────────────────────

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $monthlyPriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $yearlyPriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $setupFeeNet = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
    private string $taxRate = '19.00';

    #[ORM\Column(length: 3)]
    private string $currency = 'EUR';

    // ── Trial ─────────────────────────────────────────────────────────────────

    #[ORM\Column(type: 'boolean')]
    private bool $trialAvailable = false;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $trialDays = null;

    // ── Display ───────────────────────────────────────────────────────────────

    #[ORM\Column(type: 'integer')]
    private int $sortOrder = 0;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(targetEntity: TenantModule::class, mappedBy: 'module')]
    private Collection $tenantModules;

    public function __construct()
    {
        $this->tenantModules = new ArrayCollection();
        $this->createdAt     = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    // ── Getters / Setters ─────────────────────────────────────────────────────

    public function getId(): ?int { return $this->id; }

    public function getKey(): string { return $this->key; }
    public function setKey(string $key): static { $this->key = $key; return $this; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getShortDescription(): ?string { return $this->shortDescription; }
    public function setShortDescription(?string $v): static { $this->shortDescription = $v; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function getCategory(): ?ModuleCategory { return $this->category; }
    public function setCategory(?ModuleCategory $category): static { $this->category = $category; return $this; }

    public function getIcon(): ?string { return $this->icon; }
    public function setIcon(?string $icon): static { $this->icon = $icon; return $this; }

    public function getColor(): ?string { return $this->color; }
    public function setColor(?string $color): static { $this->color = $color; return $this; }

    public function isCore(): bool { return $this->isCore; }
    public function setIsCore(bool $v): static { $this->isCore = $v; return $this; }

    /** @deprecated use isCore() */
    public function isCoreModule(): bool { return $this->isCore; }
    /** @deprecated use setIsCore() */
    public function setIsCoreModule(bool $v): static { $this->isCore = $v; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $isActive): static { $this->isActive = $isActive; return $this; }

    public function isPublic(): bool { return $this->isPublic; }
    public function setIsPublic(bool $v): static { $this->isPublic = $v; return $this; }

    public function isBookable(): bool { return $this->isBookable; }
    public function setIsBookable(bool $v): static { $this->isBookable = $v; return $this; }

    public function isAddon(): bool { return $this->isAddon; }
    public function setIsAddon(bool $v): static { $this->isAddon = $v; return $this; }

    public function isComingSoon(): bool { return $this->isComingSoon; }
    public function setIsComingSoon(bool $v): static { $this->isComingSoon = $v; return $this; }

    public function isBeta(): bool { return $this->isBeta; }
    public function setIsBeta(bool $v): static { $this->isBeta = $v; return $this; }

    public function getRequiresModuleKeys(): ?array { return $this->requiresModuleKeys; }
    public function setRequiresModuleKeys(?array $v): static { $this->requiresModuleKeys = $v; return $this; }

    public function getConflictsWithModuleKeys(): ?array { return $this->conflictsWithModuleKeys; }
    public function setConflictsWithModuleKeys(?array $v): static { $this->conflictsWithModuleKeys = $v; return $this; }

    public function getDefaultIncludedInPlans(): ?array { return $this->defaultIncludedInPlans; }
    public function setDefaultIncludedInPlans(?array $v): static { $this->defaultIncludedInPlans = $v; return $this; }

    public function getMonthlyPriceNet(): ?string { return $this->monthlyPriceNet; }
    public function setMonthlyPriceNet(?string $v): static { $this->monthlyPriceNet = $v; return $this; }

    public function getYearlyPriceNet(): ?string { return $this->yearlyPriceNet; }
    public function setYearlyPriceNet(?string $v): static { $this->yearlyPriceNet = $v; return $this; }

    public function getSetupFeeNet(): ?string { return $this->setupFeeNet; }
    public function setSetupFeeNet(?string $v): static { $this->setupFeeNet = $v; return $this; }

    public function getTaxRate(): string { return $this->taxRate; }
    public function setTaxRate(string $v): static { $this->taxRate = $v; return $this; }

    public function getCurrency(): string { return $this->currency; }
    public function setCurrency(string $v): static { $this->currency = $v; return $this; }

    public function isTrialAvailable(): bool { return $this->trialAvailable; }
    public function setTrialAvailable(bool $v): static { $this->trialAvailable = $v; return $this; }

    public function getTrialDays(): ?int { return $this->trialDays; }
    public function setTrialDays(?int $v): static { $this->trialDays = $v; return $this; }

    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $sortOrder): static { $this->sortOrder = $sortOrder; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function getTenantModules(): Collection { return $this->tenantModules; }

    public function __toString(): string { return $this->name; }
}

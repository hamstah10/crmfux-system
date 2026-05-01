<?php

namespace App\Entity\PlatformBilling;

use App\Enum\AddonBillingType;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'platform_addons')]
#[ORM\HasLifecycleCallbacks]
class PlatformAddon
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    private string $addonKey = '';

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $category = null;

    #[ORM\Column(length: 30, enumType: AddonBillingType::class)]
    private AddonBillingType $billingType = AddonBillingType::Monthly;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $unitName = null;

    // ── Pricing ───────────────────────────────────────────────────────────────

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $monthlyPriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $yearlyPriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $oneTimePriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $setupFeeNet = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
    private string $taxRate = '19.00';

    #[ORM\Column(length: 3)]
    private string $currency = 'EUR';

    // ── Quantity ──────────────────────────────────────────────────────────────

    #[ORM\Column(type: 'integer')]
    private int $includedQuantity = 0;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $maxQuantity = null;

    #[ORM\Column(type: 'boolean')]
    private bool $isQuantityBased = false;

    // ── Requirements ─────────────────────────────────────────────────────────

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $requiresModuleKeys = null;

    // ── Status ────────────────────────────────────────────────────────────────

    #[ORM\Column(type: 'boolean')]
    private bool $isActive = true;

    #[ORM\Column(type: 'integer')]
    private int $sortOrder = 0;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(targetEntity: TenantAddon::class, mappedBy: 'addon')]
    private Collection $tenantAddons;

    public function __construct()
    {
        $this->tenantAddons = new ArrayCollection();
        $this->createdAt    = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getAddonKey(): string { return $this->addonKey; }
    public function setAddonKey(string $v): static { $this->addonKey = $v; return $this; }

    public function getName(): string { return $this->name; }
    public function setName(string $v): static { $this->name = $v; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): static { $this->description = $v; return $this; }

    public function getCategory(): ?string { return $this->category; }
    public function setCategory(?string $v): static { $this->category = $v; return $this; }

    public function getBillingType(): AddonBillingType { return $this->billingType; }
    public function setBillingType(AddonBillingType $v): static { $this->billingType = $v; return $this; }

    public function getUnitName(): ?string { return $this->unitName; }
    public function setUnitName(?string $v): static { $this->unitName = $v; return $this; }

    public function getMonthlyPriceNet(): ?string { return $this->monthlyPriceNet; }
    public function setMonthlyPriceNet(?string $v): static { $this->monthlyPriceNet = $v; return $this; }

    public function getYearlyPriceNet(): ?string { return $this->yearlyPriceNet; }
    public function setYearlyPriceNet(?string $v): static { $this->yearlyPriceNet = $v; return $this; }

    public function getOneTimePriceNet(): ?string { return $this->oneTimePriceNet; }
    public function setOneTimePriceNet(?string $v): static { $this->oneTimePriceNet = $v; return $this; }

    public function getSetupFeeNet(): ?string { return $this->setupFeeNet; }
    public function setSetupFeeNet(?string $v): static { $this->setupFeeNet = $v; return $this; }

    public function getTaxRate(): string { return $this->taxRate; }
    public function setTaxRate(string $v): static { $this->taxRate = $v; return $this; }

    public function getCurrency(): string { return $this->currency; }
    public function setCurrency(string $v): static { $this->currency = $v; return $this; }

    public function getIncludedQuantity(): int { return $this->includedQuantity; }
    public function setIncludedQuantity(int $v): static { $this->includedQuantity = $v; return $this; }

    public function getMaxQuantity(): ?int { return $this->maxQuantity; }
    public function setMaxQuantity(?int $v): static { $this->maxQuantity = $v; return $this; }

    public function isQuantityBased(): bool { return $this->isQuantityBased; }
    public function setIsQuantityBased(bool $v): static { $this->isQuantityBased = $v; return $this; }

    public function getRequiresModuleKeys(): ?array { return $this->requiresModuleKeys; }
    public function setRequiresModuleKeys(?array $v): static { $this->requiresModuleKeys = $v; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $v): static { $this->isActive = $v; return $this; }

    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $v): static { $this->sortOrder = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function getTenantAddons(): Collection { return $this->tenantAddons; }

    public function __toString(): string { return $this->name; }
}

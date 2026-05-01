<?php

namespace App\Entity\Core;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'subscription_plans')]
#[ORM\HasLifecycleCallbacks]
class SubscriptionPlan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'plan_key', length: 100, unique: true)]
    private string $key = '';

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $badge = null;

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

    // ── Contents ──────────────────────────────────────────────────────────────

    /** @var string[] module keys included in this plan */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $includedModuleKeys = null;

    /** @var array<string, int> addon_key => default quantity */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $includedAddonKeys = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $limitsJson = null;

    // ── Legacy compat (was includesJson) ─────────────────────────────────────

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $includesJson = null;

    // ── Limits (legacy columns) ───────────────────────────────────────────────

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $userLimit = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $leadLimit = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $vehicleLimit = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $apiRequestLimit = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $supportLevel = null;

    // ── Visibility ────────────────────────────────────────────────────────────

    #[ORM\Column(type: 'boolean')]
    private bool $isPublic = true;

    #[ORM\Column(type: 'boolean')]
    private bool $isPopular = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isCustom = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive = true;

    #[ORM\Column(type: 'integer')]
    private int $sortOrder = 0;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(targetEntity: TenantSubscription::class, mappedBy: 'plan')]
    private Collection $subscriptions;

    public function __construct()
    {
        $this->subscriptions = new ArrayCollection();
        $this->createdAt     = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getKey(): string { return $this->key; }
    public function setKey(string $key): static { $this->key = $key; return $this; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function getBadge(): ?string { return $this->badge; }
    public function setBadge(?string $v): static { $this->badge = $v; return $this; }

    public function getMonthlyPriceNet(): ?string { return $this->monthlyPriceNet; }
    public function setMonthlyPriceNet(?string $monthlyPriceNet): static { $this->monthlyPriceNet = $monthlyPriceNet; return $this; }

    public function getYearlyPriceNet(): ?string { return $this->yearlyPriceNet; }
    public function setYearlyPriceNet(?string $yearlyPriceNet): static { $this->yearlyPriceNet = $yearlyPriceNet; return $this; }

    public function getSetupFeeNet(): ?string { return $this->setupFeeNet; }
    public function setSetupFeeNet(?string $setupFeeNet): static { $this->setupFeeNet = $setupFeeNet; return $this; }

    public function getTaxRate(): string { return $this->taxRate; }
    public function setTaxRate(string $taxRate): static { $this->taxRate = $taxRate; return $this; }

    public function getCurrency(): string { return $this->currency; }
    public function setCurrency(string $currency): static { $this->currency = $currency; return $this; }

    public function getIncludedModuleKeys(): array { return $this->includedModuleKeys ?? []; }
    public function setIncludedModuleKeys(array $v): static { $this->includedModuleKeys = array_values($v); return $this; }

    public function getIncludedAddonKeys(): array { return $this->includedAddonKeys ?? []; }
    public function setIncludedAddonKeys(array $v): static { $this->includedAddonKeys = $v; return $this; }

    public function getLimitsJson(): ?array { return $this->limitsJson; }
    public function setLimitsJson(?array $v): static { $this->limitsJson = $v; return $this; }

    public function getLimit(string $key, mixed $default = null): mixed
    {
        return $this->limitsJson[$key] ?? $default;
    }

    public function getIncludesJson(): ?array { return $this->includesJson; }
    public function setIncludesJson(?array $includesJson): static { $this->includesJson = $includesJson; return $this; }

    public function getUserLimit(): ?int { return $this->userLimit; }
    public function setUserLimit(?int $userLimit): static { $this->userLimit = $userLimit; return $this; }

    public function getLeadLimit(): ?int { return $this->leadLimit; }
    public function setLeadLimit(?int $leadLimit): static { $this->leadLimit = $leadLimit; return $this; }

    public function getVehicleLimit(): ?int { return $this->vehicleLimit; }
    public function setVehicleLimit(?int $vehicleLimit): static { $this->vehicleLimit = $vehicleLimit; return $this; }

    public function getApiRequestLimit(): ?int { return $this->apiRequestLimit; }
    public function setApiRequestLimit(?int $apiRequestLimit): static { $this->apiRequestLimit = $apiRequestLimit; return $this; }

    public function getSupportLevel(): ?string { return $this->supportLevel; }
    public function setSupportLevel(?string $supportLevel): static { $this->supportLevel = $supportLevel; return $this; }

    public function isPublic(): bool { return $this->isPublic; }
    public function setIsPublic(bool $v): static { $this->isPublic = $v; return $this; }

    public function isPopular(): bool { return $this->isPopular; }
    public function setIsPopular(bool $v): static { $this->isPopular = $v; return $this; }

    public function isCustom(): bool { return $this->isCustom; }
    public function setIsCustom(bool $isCustom): static { $this->isCustom = $isCustom; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $isActive): static { $this->isActive = $isActive; return $this; }

    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $sortOrder): static { $this->sortOrder = $sortOrder; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function getSubscriptions(): Collection { return $this->subscriptions; }

    // ── Backward-compat ───────────────────────────────────────────────────────

    public function getPriceMonthly(): string { return $this->monthlyPriceNet ?? '0.00'; }
    public function setPriceMonthly(string $v): static { $this->monthlyPriceNet = $v; return $this; }

    public function getPriceYearly(): ?string { return $this->yearlyPriceNet; }
    public function setPriceYearly(?string $v): static { $this->yearlyPriceNet = $v; return $this; }

    public function getIncludedModules(): array
    {
        return $this->includedModuleKeys ?? ($this->includesJson['modules'] ?? []);
    }

    public function setIncludedModules(array $v): static
    {
        $this->includedModuleKeys = array_values($v);
        return $this;
    }

    // ── Virtual JSON string getters/setters for EasyAdmin TextField compat ────

    public function getIncludedModulesSummary(): string
    {
        $count = count($this->includedModuleKeys ?? []);
        return $count . ' ' . ($count === 1 ? 'Modul' : 'Module');
    }

    public function getIncludedAddonsJson(): string
    {
        return $this->includedAddonKeys
            ? (json_encode($this->includedAddonKeys, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '')
            : '';
    }

    public function setIncludedAddonsJson(?string $json): static
    {
        $json = trim((string) $json);
        $this->includedAddonKeys = $json === '' ? null : (json_decode($json, true) ?: null);
        return $this;
    }

    public function getLimitsJsonText(): string
    {
        return $this->limitsJson
            ? (json_encode($this->limitsJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '')
            : '';
    }

    public function setLimitsJsonText(?string $json): static
    {
        $json = trim((string) $json);
        $this->limitsJson = $json === '' ? null : (json_decode($json, true) ?: null);
        return $this;
    }

    public function touchUpdatedAt(): static { $this->updatedAt = new \DateTimeImmutable(); return $this; }

    public function __toString(): string { return $this->name; }
}

<?php

namespace App\Entity\PlatformBilling;

use App\Entity\Core\Tenant;
use App\Entity\Core\TenantSubscription;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'tenant_addons')]
#[ORM\HasLifecycleCallbacks]
class TenantAddon
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: TenantSubscription::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?TenantSubscription $subscription = null;

    #[ORM\ManyToOne(targetEntity: PlatformAddon::class, inversedBy: 'tenantAddons')]
    #[ORM\JoinColumn(nullable: false)]
    private ?PlatformAddon $addon = null;

    #[ORM\Column(type: 'integer')]
    private int $quantity = 1;

    #[ORM\Column(length: 20)]
    private string $status = 'active';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $unitPriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $totalPriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
    private string $taxRate = '19.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $totalGross = null;

    #[ORM\Column(length: 3)]
    private string $currency = 'EUR';

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $startsAt = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $endsAt = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $cancelledAt = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $settingsJson = null;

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
    public function setTenant(?Tenant $v): static { $this->tenant = $v; return $this; }

    public function getSubscription(): ?TenantSubscription { return $this->subscription; }
    public function setSubscription(?TenantSubscription $v): static { $this->subscription = $v; return $this; }

    public function getAddon(): ?PlatformAddon { return $this->addon; }
    public function setAddon(?PlatformAddon $v): static { $this->addon = $v; return $this; }

    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $v): static { $this->quantity = $v; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $v): static { $this->status = $v; return $this; }

    public function getUnitPriceNet(): ?string { return $this->unitPriceNet; }
    public function setUnitPriceNet(?string $v): static { $this->unitPriceNet = $v; return $this; }

    public function getTotalPriceNet(): ?string { return $this->totalPriceNet; }
    public function setTotalPriceNet(?string $v): static { $this->totalPriceNet = $v; return $this; }

    public function getTaxRate(): string { return $this->taxRate; }
    public function setTaxRate(string $v): static { $this->taxRate = $v; return $this; }

    public function getTotalGross(): ?string { return $this->totalGross; }
    public function setTotalGross(?string $v): static { $this->totalGross = $v; return $this; }

    public function getCurrency(): string { return $this->currency; }
    public function setCurrency(string $v): static { $this->currency = $v; return $this; }

    public function getStartsAt(): ?\DateTimeImmutable { return $this->startsAt; }
    public function setStartsAt(?\DateTimeImmutable $v): static { $this->startsAt = $v; return $this; }

    public function getEndsAt(): ?\DateTimeImmutable { return $this->endsAt; }
    public function setEndsAt(?\DateTimeImmutable $v): static { $this->endsAt = $v; return $this; }

    public function getCancelledAt(): ?\DateTimeImmutable { return $this->cancelledAt; }
    public function setCancelledAt(?\DateTimeImmutable $v): static { $this->cancelledAt = $v; return $this; }

    public function getSettingsJson(): ?array { return $this->settingsJson; }
    public function setSettingsJson(?array $v): static { $this->settingsJson = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function isActive(): bool
    {
        return $this->status === 'active'
            && ($this->endsAt === null || $this->endsAt >= new \DateTimeImmutable('today'));
    }
}

<?php

namespace App\Entity\Catalog;

use App\Entity\Core\Tenant;
use App\Entity\Core\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'catalog_price_history')]
class CatalogPriceHistory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: CatalogItem::class, inversedBy: 'priceHistory')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?CatalogItem $catalogItem = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $oldPurchasePriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $newPurchasePriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $oldRegularPriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $newRegularPriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $oldSalePriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $newSalePriceNet = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $changedBy = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $changedAt;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $reason = null;

    public function __construct()
    {
        $this->changedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $v): static { $this->tenant = $v; return $this; }
    public function getCatalogItem(): ?CatalogItem { return $this->catalogItem; }
    public function setCatalogItem(?CatalogItem $v): static { $this->catalogItem = $v; return $this; }
    public function getOldPurchasePriceNet(): ?string { return $this->oldPurchasePriceNet; }
    public function setOldPurchasePriceNet(?string $v): static { $this->oldPurchasePriceNet = $v; return $this; }
    public function getNewPurchasePriceNet(): ?string { return $this->newPurchasePriceNet; }
    public function setNewPurchasePriceNet(?string $v): static { $this->newPurchasePriceNet = $v; return $this; }
    public function getOldRegularPriceNet(): ?string { return $this->oldRegularPriceNet; }
    public function setOldRegularPriceNet(?string $v): static { $this->oldRegularPriceNet = $v; return $this; }
    public function getNewRegularPriceNet(): ?string { return $this->newRegularPriceNet; }
    public function setNewRegularPriceNet(?string $v): static { $this->newRegularPriceNet = $v; return $this; }
    public function getOldSalePriceNet(): ?string { return $this->oldSalePriceNet; }
    public function setOldSalePriceNet(?string $v): static { $this->oldSalePriceNet = $v; return $this; }
    public function getNewSalePriceNet(): ?string { return $this->newSalePriceNet; }
    public function setNewSalePriceNet(?string $v): static { $this->newSalePriceNet = $v; return $this; }
    public function getChangedBy(): ?User { return $this->changedBy; }
    public function setChangedBy(?User $v): static { $this->changedBy = $v; return $this; }
    public function getChangedAt(): \DateTimeImmutable { return $this->changedAt; }
    public function setChangedAt(\DateTimeImmutable $v): static { $this->changedAt = $v; return $this; }
    public function getReason(): ?string { return $this->reason; }
    public function setReason(?string $v): static { $this->reason = $v; return $this; }
}

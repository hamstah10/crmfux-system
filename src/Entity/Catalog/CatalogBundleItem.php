<?php

namespace App\Entity\Catalog;

use App\Entity\Core\Tenant;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'catalog_bundle_items')]
#[ORM\HasLifecycleCallbacks]
class CatalogBundleItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: CatalogItem::class, inversedBy: 'bundleItems')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE', name: 'bundle_id')]
    private ?CatalogItem $bundle = null;

    #[ORM\ManyToOne(targetEntity: CatalogItem::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE', name: 'item_id')]
    private ?CatalogItem $item = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $quantity = '1.00';

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $sortOrder = 0;

    #[ORM\Column(type: 'boolean')]
    private bool $isOptional = false;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $priceOverrideNet = null;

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
    public function getBundle(): ?CatalogItem { return $this->bundle; }
    public function setBundle(?CatalogItem $v): static { $this->bundle = $v; return $this; }
    public function getItem(): ?CatalogItem { return $this->item; }
    public function setItem(?CatalogItem $v): static { $this->item = $v; return $this; }
    public function getQuantity(): string { return $this->quantity; }
    public function setQuantity(string $v): static { $this->quantity = $v; return $this; }
    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $v): static { $this->sortOrder = $v; return $this; }
    public function getPosition(): int { return $this->sortOrder; }
    public function setPosition(int $v): static { $this->sortOrder = $v; return $this; }
    public function isOptional(): bool { return $this->isOptional; }
    public function setIsOptional(bool $v): static { $this->isOptional = $v; return $this; }
    public function getPriceOverrideNet(): ?string { return $this->priceOverrideNet; }
    public function setPriceOverrideNet(?string $v): static { $this->priceOverrideNet = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
}

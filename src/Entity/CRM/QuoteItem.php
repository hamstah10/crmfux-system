<?php

namespace App\Entity\CRM;

use App\Entity\Catalog\CatalogItem;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'quote_items')]
#[ORM\HasLifecycleCallbacks]
class QuoteItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Quote::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Quote $quote = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $title = null;

    #[ORM\Column(type: 'text')]
    private string $description = '';

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $serviceType = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $stage = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $quantity = '1.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $unitPrice = '0.00';

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
    private string $taxRate = '19.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $totalNet = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $totalTax = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $totalGross = '0.00';

    #[ORM\ManyToOne(targetEntity: CatalogItem::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?CatalogItem $catalogItem = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $sku = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $purchasePriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $marginNet = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2, nullable: true)]
    private ?string $marginPercent = null;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $position = 0;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void { $this->updatedAt = new \DateTimeImmutable(); }

    public function calculateTotals(): void
    {
        $net  = round((float) $this->quantity * (float) $this->unitPrice, 2);
        $tax  = round($net * (float) $this->taxRate / 100, 2);
        $this->totalNet   = number_format($net, 2, '.', '');
        $this->totalTax   = number_format($tax, 2, '.', '');
        $this->totalGross = number_format($net + $tax, 2, '.', '');
    }

    public function getId(): ?int { return $this->id; }
    public function getQuote(): ?Quote { return $this->quote; }
    public function setQuote(?Quote $quote): static { $this->quote = $quote; return $this; }
    public function getTitle(): ?string { return $this->title; }
    public function setTitle(?string $title): static { $this->title = $title; return $this; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): static { $this->description = $description; return $this; }
    public function getServiceType(): ?string { return $this->serviceType; }
    public function setServiceType(?string $v): static { $this->serviceType = $v; return $this; }
    public function getStage(): ?string { return $this->stage; }
    public function setStage(?string $v): static { $this->stage = $v; return $this; }
    public function getQuantity(): string { return $this->quantity; }
    public function setQuantity(string $quantity): static { $this->quantity = $quantity; return $this; }
    public function getUnitPrice(): string { return $this->unitPrice; }
    public function setUnitPrice(string $unitPrice): static { $this->unitPrice = $unitPrice; return $this; }
    public function getTaxRate(): string { return $this->taxRate; }
    public function setTaxRate(string $taxRate): static { $this->taxRate = $taxRate; return $this; }
    public function getTotalNet(): string { return $this->totalNet; }
    public function getTotalTax(): string { return $this->totalTax; }
    public function getTotalGross(): string { return $this->totalGross; }
    public function getPosition(): int { return $this->position; }
    public function setPosition(int $position): static { $this->position = $position; return $this; }
    public function getSortOrder(): int { return $this->position; }
    public function setSortOrder(int $sortOrder): static { $this->position = $sortOrder; return $this; }
    public function getCatalogItem(): ?CatalogItem { return $this->catalogItem; }
    public function setCatalogItem(?CatalogItem $v): static { $this->catalogItem = $v; return $this; }
    public function getSku(): ?string { return $this->sku; }
    public function setSku(?string $v): static { $this->sku = $v; return $this; }
    public function getPurchasePriceNet(): ?string { return $this->purchasePriceNet; }
    public function setPurchasePriceNet(?string $v): static { $this->purchasePriceNet = $v; return $this; }
    public function getMarginNet(): ?string { return $this->marginNet; }
    public function setMarginNet(?string $v): static { $this->marginNet = $v; return $this; }
    public function getMarginPercent(): ?string { return $this->marginPercent; }
    public function setMarginPercent(?string $v): static { $this->marginPercent = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function getLineTotal(): float
    {
        return (float) $this->quantity * (float) $this->unitPrice;
    }
}

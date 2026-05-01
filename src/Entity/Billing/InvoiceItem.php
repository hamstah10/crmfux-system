<?php

namespace App\Entity\Billing;

use App\Entity\Catalog\CatalogItem;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'invoice_items')]
#[ORM\HasLifecycleCallbacks]
class InvoiceItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Invoice::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Invoice $invoice = null;

    #[ORM\Column(length: 255)]
    private string $title = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $quantity = '1.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $unitPriceNet = '0.00';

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

    #[ORM\Column(type: 'integer')]
    private int $sortOrder = 0;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function calculateTotals(): void
    {
        $net   = round((float) $this->quantity * (float) $this->unitPriceNet, 2);
        $tax   = round($net * ((float) $this->taxRate / 100), 2);
        $this->totalNet   = number_format($net, 2, '.', '');
        $this->totalTax   = number_format($tax, 2, '.', '');
        $this->totalGross = number_format($net + $tax, 2, '.', '');
    }

    public function getId(): ?int { return $this->id; }
    public function getInvoice(): ?Invoice { return $this->invoice; }
    public function setInvoice(?Invoice $i): static { $this->invoice = $i; return $this; }
    public function getTitle(): string { return $this->title; }
    public function setTitle(string $v): static { $this->title = $v; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): static { $this->description = $v; return $this; }
    public function getQuantity(): string { return $this->quantity; }
    public function setQuantity(string $v): static { $this->quantity = $v; return $this; }
    public function getUnitPriceNet(): string { return $this->unitPriceNet; }
    public function setUnitPriceNet(string $v): static { $this->unitPriceNet = $v; return $this; }
    public function getTaxRate(): string { return $this->taxRate; }
    public function setTaxRate(string $v): static { $this->taxRate = $v; return $this; }
    public function getTotalNet(): string { return $this->totalNet; }
    public function getTotalTax(): string { return $this->totalTax; }
    public function getTotalGross(): string { return $this->totalGross; }
    public function getCatalogItem(): ?CatalogItem { return $this->catalogItem; }
    public function setCatalogItem(?CatalogItem $v): static { $this->catalogItem = $v; return $this; }
    public function getSku(): ?string { return $this->sku; }
    public function setSku(?string $v): static { $this->sku = $v; return $this; }
    public function getPurchasePriceNet(): ?string { return $this->purchasePriceNet; }
    public function setPurchasePriceNet(?string $v): static { $this->purchasePriceNet = $v; return $this; }
    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $v): static { $this->sortOrder = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}

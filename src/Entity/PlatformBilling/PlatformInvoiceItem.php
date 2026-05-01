<?php

namespace App\Entity\PlatformBilling;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'platform_invoice_items')]
#[ORM\HasLifecycleCallbacks]
class PlatformInvoiceItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: PlatformInvoice::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?PlatformInvoice $invoice = null;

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

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $periodStart = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $periodEnd = null;

    #[ORM\Column(type: 'integer')]
    private int $sortOrder = 0;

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

    public function calculateTotals(): void
    {
        $net = round((float)$this->quantity * (float)$this->unitPriceNet, 2);
        $tax = round($net * ((float)$this->taxRate / 100), 2);

        $this->totalNet = number_format($net, 2, '.', '');
        $this->totalTax = number_format($tax, 2, '.', '');
        $this->totalGross = number_format($net + $tax, 2, '.', '');
    }

    public function getId(): ?int { return $this->id; }
    public function getInvoice(): ?PlatformInvoice { return $this->invoice; }
    public function setInvoice(?PlatformInvoice $invoice): static { $this->invoice = $invoice; return $this; }
    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): static { $this->title = $title; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }
    public function getQuantity(): string { return $this->quantity; }
    public function setQuantity(string $quantity): static { $this->quantity = $quantity; return $this; }
    public function getUnitPriceNet(): string { return $this->unitPriceNet; }
    public function setUnitPriceNet(string $unitPriceNet): static { $this->unitPriceNet = $unitPriceNet; return $this; }
    public function getTaxRate(): string { return $this->taxRate; }
    public function setTaxRate(string $taxRate): static { $this->taxRate = $taxRate; return $this; }
    public function getTotalNet(): string { return $this->totalNet; }
    public function getTotalTax(): string { return $this->totalTax; }
    public function getTotalGross(): string { return $this->totalGross; }
    public function getPeriodStart(): ?\DateTimeImmutable { return $this->periodStart; }
    public function setPeriodStart(?\DateTimeImmutable $periodStart): static { $this->periodStart = $periodStart; return $this; }
    public function getPeriodEnd(): ?\DateTimeImmutable { return $this->periodEnd; }
    public function setPeriodEnd(?\DateTimeImmutable $periodEnd): static { $this->periodEnd = $periodEnd; return $this; }
    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $sortOrder): static { $this->sortOrder = $sortOrder; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
}

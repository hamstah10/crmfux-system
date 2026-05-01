<?php

namespace App\Entity\PlatformBilling;

use App\Entity\Core\Tenant;
use App\Entity\Core\TenantSubscription;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'platform_invoices')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['invoice_number'])]
#[ORM\Index(columns: ['status'])]
#[ORM\Index(columns: ['payment_status'])]
class PlatformInvoice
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

    #[ORM\Column(length: 50, nullable: true, unique: true)]
    private ?string $invoiceNumber = null;

    #[ORM\Column(length: 20)]
    private string $status = 'draft';

    #[ORM\Column(length: 20)]
    private string $paymentStatus = 'open';

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $invoiceDate;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $dueDate = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $cancelledAt = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $netAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
    private string $taxRate = '19.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $taxAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $grossAmount = '0.00';

    #[ORM\Column(length: 3)]
    private string $currency = 'EUR';

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $customerSnapshot = null;

    #[ORM\Column(length: 20)]
    private string $provider = 'internal';

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $externalInvoiceId = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $externalUrl = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $pdfPath = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(targetEntity: PlatformInvoiceItem::class, mappedBy: 'invoice', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['sortOrder' => 'ASC'])]
    private Collection $items;

    public function __construct()
    {
        $this->invoiceDate = new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
        $this->items = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $tenant): static { $this->tenant = $tenant; return $this; }
    public function getSubscription(): ?TenantSubscription { return $this->subscription; }
    public function setSubscription(?TenantSubscription $subscription): static { $this->subscription = $subscription; return $this; }
    public function getInvoiceNumber(): ?string { return $this->invoiceNumber; }
    public function setInvoiceNumber(?string $invoiceNumber): static { $this->invoiceNumber = $invoiceNumber; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }
    public function getPaymentStatus(): string { return $this->paymentStatus; }
    public function setPaymentStatus(string $paymentStatus): static { $this->paymentStatus = $paymentStatus; return $this; }
    public function getInvoiceDate(): \DateTimeImmutable { return $this->invoiceDate; }
    public function setInvoiceDate(\DateTimeImmutable $invoiceDate): static { $this->invoiceDate = $invoiceDate; return $this; }
    public function getDueDate(): ?\DateTimeImmutable { return $this->dueDate; }
    public function setDueDate(?\DateTimeImmutable $dueDate): static { $this->dueDate = $dueDate; return $this; }
    public function getPaidAt(): ?\DateTimeImmutable { return $this->paidAt; }
    public function setPaidAt(?\DateTimeImmutable $paidAt): static { $this->paidAt = $paidAt; return $this; }
    public function getCancelledAt(): ?\DateTimeImmutable { return $this->cancelledAt; }
    public function setCancelledAt(?\DateTimeImmutable $cancelledAt): static { $this->cancelledAt = $cancelledAt; return $this; }
    public function getNetAmount(): string { return $this->netAmount; }
    public function setNetAmount(string $netAmount): static { $this->netAmount = $netAmount; return $this; }
    public function getTaxRate(): string { return $this->taxRate; }
    public function setTaxRate(string $taxRate): static { $this->taxRate = $taxRate; return $this; }
    public function getTaxAmount(): string { return $this->taxAmount; }
    public function setTaxAmount(string $taxAmount): static { $this->taxAmount = $taxAmount; return $this; }
    public function getGrossAmount(): string { return $this->grossAmount; }
    public function setGrossAmount(string $grossAmount): static { $this->grossAmount = $grossAmount; return $this; }
    public function getCurrency(): string { return $this->currency; }
    public function setCurrency(string $currency): static { $this->currency = $currency; return $this; }
    public function getCustomerSnapshot(): ?array { return $this->customerSnapshot; }
    public function setCustomerSnapshot(?array $customerSnapshot): static { $this->customerSnapshot = $customerSnapshot; return $this; }
    public function getProvider(): string { return $this->provider; }
    public function setProvider(string $provider): static { $this->provider = $provider; return $this; }
    public function getExternalInvoiceId(): ?string { return $this->externalInvoiceId; }
    public function setExternalInvoiceId(?string $externalInvoiceId): static { $this->externalInvoiceId = $externalInvoiceId; return $this; }
    public function getExternalUrl(): ?string { return $this->externalUrl; }
    public function setExternalUrl(?string $externalUrl): static { $this->externalUrl = $externalUrl; return $this; }
    public function getPdfPath(): ?string { return $this->pdfPath; }
    public function setPdfPath(?string $pdfPath): static { $this->pdfPath = $pdfPath; return $this; }
    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): static { $this->notes = $notes; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function getItems(): Collection { return $this->items; }

    public function addItem(PlatformInvoiceItem $item): static
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setInvoice($this);
        }

        return $this;
    }

    public function recalculateTotals(): void
    {
        $net = 0.0;
        $tax = 0.0;
        foreach ($this->items as $item) {
            $item->calculateTotals();
            $net += (float)$item->getTotalNet();
            $tax += (float)$item->getTotalTax();
        }

        $this->netAmount = number_format($net, 2, '.', '');
        $this->taxAmount = number_format($tax, 2, '.', '');
        $this->grossAmount = number_format($net + $tax, 2, '.', '');
    }

    public function __toString(): string
    {
        return $this->invoiceNumber ?? ('PlatformInvoice #' . $this->id);
    }
}

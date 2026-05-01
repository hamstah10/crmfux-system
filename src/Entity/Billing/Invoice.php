<?php

namespace App\Entity\Billing;

use App\Entity\Core\Tenant;
use App\Entity\Core\User;
use App\Entity\CRM\Customer;
use App\Entity\CRM\Order;
use App\Entity\CRM\Quote;
use App\Entity\CRM\Vehicle;
use App\Enum\InvoiceProvider;
use App\Enum\InvoiceStatus;
use App\Enum\InvoiceSyncStatus;
use App\Enum\PaymentStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'invoices')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['tenant_id', 'status'])]
class Invoice
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Customer $customer = null;

    #[ORM\ManyToOne(targetEntity: Vehicle::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Vehicle $vehicle = null;

    #[ORM\ManyToOne(targetEntity: Order::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Order $order = null;

    #[ORM\ManyToOne(targetEntity: Quote::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Quote $quote = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $createdBy = null;

    #[ORM\Column(type: 'string', enumType: InvoiceProvider::class, length: 30)]
    private InvoiceProvider $provider = InvoiceProvider::Internal;

    #[ORM\Column(type: 'string', enumType: InvoiceStatus::class, length: 30)]
    private InvoiceStatus $status = InvoiceStatus::Draft;

    #[ORM\Column(type: 'string', enumType: PaymentStatus::class, length: 30)]
    private PaymentStatus $paymentStatus = PaymentStatus::Open;

    #[ORM\Column(type: 'string', enumType: InvoiceSyncStatus::class, length: 30)]
    private InvoiceSyncStatus $syncStatus = InvoiceSyncStatus::NotSynced;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $invoiceNumber = null;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $invoiceDate;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $dueDate = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $netAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $taxAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $grossAmount = '0.00';

    #[ORM\Column(length: 3)]
    private string $currency = 'EUR';

    #[ORM\Column(length: 10)]
    private string $invoiceLocale = 'de';

    // Customer snapshots (frozen at invoice creation)
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $customerNameSnapshot = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $customerEmailSnapshot = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $customerAddressSnapshot = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $vehicleSnapshot = null;

    // Tenant snapshots (frozen at invoice finalisation)
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $tenantCompanySnapshot = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $tenantAddressSnapshot = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $tenantTaxSnapshot = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $tenantBankSnapshot = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $termsText = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $footerText = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $pdfPath = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $sentAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $cancelledAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(targetEntity: InvoiceItem::class, mappedBy: 'invoice', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['sortOrder' => 'ASC'])]
    private Collection $items;

    #[ORM\OneToMany(targetEntity: InvoiceSyncLog::class, mappedBy: 'invoice', cascade: ['remove'])]
    private Collection $syncLogs;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->invoiceDate = new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
        $this->items = new ArrayCollection();
        $this->syncLogs = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void { $this->updatedAt = new \DateTimeImmutable(); }

    public function getId(): Uuid { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $t): static { $this->tenant = $t; return $this; }
    public function getCustomer(): ?Customer { return $this->customer; }
    public function setCustomer(?Customer $c): static { $this->customer = $c; return $this; }
    public function getVehicle(): ?Vehicle { return $this->vehicle; }
    public function setVehicle(?Vehicle $v): static { $this->vehicle = $v; return $this; }
    public function getOrder(): ?Order { return $this->order; }
    public function setOrder(?Order $o): static { $this->order = $o; return $this; }
    public function getQuote(): ?Quote { return $this->quote; }
    public function setQuote(?Quote $q): static { $this->quote = $q; return $this; }
    public function getCreatedBy(): ?User { return $this->createdBy; }
    public function setCreatedBy(?User $u): static { $this->createdBy = $u; return $this; }
    public function getProvider(): InvoiceProvider { return $this->provider; }
    public function setProvider(InvoiceProvider $p): static { $this->provider = $p; return $this; }
    public function getStatus(): InvoiceStatus { return $this->status; }
    public function setStatus(InvoiceStatus $s): static { $this->status = $s; return $this; }
    public function getPaymentStatus(): PaymentStatus { return $this->paymentStatus; }
    public function setPaymentStatus(PaymentStatus $s): static { $this->paymentStatus = $s; return $this; }
    public function getSyncStatus(): InvoiceSyncStatus { return $this->syncStatus; }
    public function setSyncStatus(InvoiceSyncStatus $s): static { $this->syncStatus = $s; return $this; }
    public function getInvoiceNumber(): ?string { return $this->invoiceNumber; }
    public function setInvoiceNumber(?string $n): static { $this->invoiceNumber = $n; return $this; }
    public function getInvoiceDate(): \DateTimeImmutable { return $this->invoiceDate; }
    public function setInvoiceDate(\DateTimeImmutable $d): static { $this->invoiceDate = $d; return $this; }
    public function getDueDate(): ?\DateTimeImmutable { return $this->dueDate; }
    public function setDueDate(?\DateTimeImmutable $d): static { $this->dueDate = $d; return $this; }
    public function getNetAmount(): string { return $this->netAmount; }
    public function setNetAmount(string $v): static { $this->netAmount = $v; return $this; }
    public function getTaxAmount(): string { return $this->taxAmount; }
    public function setTaxAmount(string $v): static { $this->taxAmount = $v; return $this; }
    public function getGrossAmount(): string { return $this->grossAmount; }
    public function setGrossAmount(string $v): static { $this->grossAmount = $v; return $this; }
    public function getCurrency(): string { return $this->currency; }
    public function setCurrency(string $v): static { $this->currency = $v; return $this; }
    public function getInvoiceLocale(): string { return $this->invoiceLocale; }
    public function setInvoiceLocale(string $v): static { $this->invoiceLocale = $v; return $this; }
    public function getCustomerNameSnapshot(): ?string { return $this->customerNameSnapshot; }
    public function setCustomerNameSnapshot(?string $v): static { $this->customerNameSnapshot = $v; return $this; }
    public function getCustomerEmailSnapshot(): ?string { return $this->customerEmailSnapshot; }
    public function setCustomerEmailSnapshot(?string $v): static { $this->customerEmailSnapshot = $v; return $this; }
    public function getCustomerAddressSnapshot(): ?string { return $this->customerAddressSnapshot; }
    public function setCustomerAddressSnapshot(?string $v): static { $this->customerAddressSnapshot = $v; return $this; }
    public function getVehicleSnapshot(): ?array { return $this->vehicleSnapshot; }
    public function setVehicleSnapshot(?array $v): static { $this->vehicleSnapshot = $v; return $this; }
    public function getTenantCompanySnapshot(): ?array { return $this->tenantCompanySnapshot; }
    public function setTenantCompanySnapshot(?array $v): static { $this->tenantCompanySnapshot = $v; return $this; }
    public function getTenantAddressSnapshot(): ?array { return $this->tenantAddressSnapshot; }
    public function setTenantAddressSnapshot(?array $v): static { $this->tenantAddressSnapshot = $v; return $this; }
    public function getTenantTaxSnapshot(): ?array { return $this->tenantTaxSnapshot; }
    public function setTenantTaxSnapshot(?array $v): static { $this->tenantTaxSnapshot = $v; return $this; }
    public function getTenantBankSnapshot(): ?array { return $this->tenantBankSnapshot; }
    public function setTenantBankSnapshot(?array $v): static { $this->tenantBankSnapshot = $v; return $this; }
    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $v): static { $this->notes = $v; return $this; }
    public function getTermsText(): ?string { return $this->termsText; }
    public function setTermsText(?string $v): static { $this->termsText = $v; return $this; }
    public function getFooterText(): ?string { return $this->footerText; }
    public function setFooterText(?string $v): static { $this->footerText = $v; return $this; }
    public function getPdfPath(): ?string { return $this->pdfPath; }
    public function setPdfPath(?string $v): static { $this->pdfPath = $v; return $this; }
    public function getSentAt(): ?\DateTimeImmutable { return $this->sentAt; }
    public function setSentAt(?\DateTimeImmutable $v): static { $this->sentAt = $v; return $this; }
    public function getPaidAt(): ?\DateTimeImmutable { return $this->paidAt; }
    public function setPaidAt(?\DateTimeImmutable $v): static { $this->paidAt = $v; return $this; }
    public function getCancelledAt(): ?\DateTimeImmutable { return $this->cancelledAt; }
    public function setCancelledAt(?\DateTimeImmutable $v): static { $this->cancelledAt = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function getItems(): Collection { return $this->items; }
    public function getSyncLogs(): Collection { return $this->syncLogs; }

    public function addItem(InvoiceItem $item): static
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
            $net += (float) $item->getTotalNet();
            $tax += (float) $item->getTotalTax();
        }
        $this->netAmount   = number_format($net, 2, '.', '');
        $this->taxAmount   = number_format($tax, 2, '.', '');
        $this->grossAmount = number_format($net + $tax, 2, '.', '');
    }

    public function __toString(): string { return $this->invoiceNumber ?? (string) $this->id; }
}

<?php

namespace App\Entity\Billing;

use App\Entity\Core\Tenant;
use App\Entity\CRM\Customer;
use App\Entity\CRM\Order;
use App\Entity\CRM\Quote;
use App\Repository\Billing\PaymentRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: PaymentRepository::class)]
#[ORM\Table(name: 'payments')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['tenant_id', 'status'])]
#[ORM\Index(columns: ['public_token'])]
class Payment
{
    const STATUS_PENDING   = 'pending';
    const STATUS_PAID      = 'paid';
    const STATUS_FAILED    = 'failed';
    const STATUS_REFUNDED  = 'refunded';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_EXPIRED   = 'expired';

    const METHOD_MANUAL        = 'manual';
    const METHOD_BANK_TRANSFER = 'bank_transfer';
    const METHOD_CASH          = 'cash';
    const METHOD_STRIPE        = 'stripe';
    const METHOD_PAYPAL        = 'paypal';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Customer $customer = null;

    #[ORM\ManyToOne(targetEntity: Order::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Order $order = null;

    #[ORM\ManyToOne(targetEntity: Invoice::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Invoice $invoice = null;

    #[ORM\ManyToOne(targetEntity: Quote::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Quote $quote = null;

    /** Gross amount to be paid */
    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $amount = '0.00';

    #[ORM\Column(length: 3)]
    private string $currency = 'EUR';

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_PENDING;

    /** manual | bank_transfer | cash | stripe | paypal */
    #[ORM\Column(length: 30)]
    private string $paymentMethod = self::METHOD_MANUAL;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    /** Unique token for the public /pay/{token} page */
    #[ORM\Column(name: 'public_token', length: 64, unique: true)]
    private string $publicToken;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $providerTransactionId = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->id          = Uuid::v4();
        $this->publicToken = bin2hex(random_bytes(32));
        $this->createdAt   = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid { return $this->id; }

    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $t): static { $this->tenant = $t; return $this; }

    public function getCustomer(): ?Customer { return $this->customer; }
    public function setCustomer(?Customer $c): static { $this->customer = $c; return $this; }

    public function getOrder(): ?Order { return $this->order; }
    public function setOrder(?Order $o): static { $this->order = $o; return $this; }

    public function getInvoice(): ?Invoice { return $this->invoice; }
    public function setInvoice(?Invoice $i): static { $this->invoice = $i; return $this; }

    public function getQuote(): ?Quote { return $this->quote; }
    public function setQuote(?Quote $q): static { $this->quote = $q; return $this; }

    public function getAmount(): string { return $this->amount; }
    public function setAmount(string $amount): static { $this->amount = $amount; return $this; }

    public function getCurrency(): string { return $this->currency; }
    public function setCurrency(string $currency): static { $this->currency = $currency; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getPaymentMethod(): string { return $this->paymentMethod; }
    public function setPaymentMethod(string $paymentMethod): static { $this->paymentMethod = $paymentMethod; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function getPublicToken(): string { return $this->publicToken; }

    public function getExpiresAt(): ?\DateTimeImmutable { return $this->expiresAt; }
    public function setExpiresAt(?\DateTimeImmutable $expiresAt): static { $this->expiresAt = $expiresAt; return $this; }

    public function getPaidAt(): ?\DateTimeImmutable { return $this->paidAt; }
    public function setPaidAt(?\DateTimeImmutable $paidAt): static { $this->paidAt = $paidAt; return $this; }

    public function getProviderTransactionId(): ?string { return $this->providerTransactionId; }
    public function setProviderTransactionId(?string $id): static { $this->providerTransactionId = $id; return $this; }

    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): static { $this->notes = $notes; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function isPending(): bool   { return $this->status === self::STATUS_PENDING; }
    public function isPaid(): bool      { return $this->status === self::STATUS_PAID; }
    public function isExpired(): bool
    {
        return $this->status === self::STATUS_PENDING
            && $this->expiresAt !== null
            && $this->expiresAt < new \DateTimeImmutable();
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING   => 'Ausstehend',
            self::STATUS_PAID      => 'Bezahlt',
            self::STATUS_FAILED    => 'Fehlgeschlagen',
            self::STATUS_REFUNDED  => 'Erstattet',
            self::STATUS_CANCELLED => 'Storniert',
            self::STATUS_EXPIRED   => 'Abgelaufen',
            default                => $this->status,
        };
    }

    public function getMethodLabel(): string
    {
        return match ($this->paymentMethod) {
            self::METHOD_MANUAL        => 'Manuell',
            self::METHOD_BANK_TRANSFER => 'Überweisung',
            self::METHOD_CASH          => 'Barzahlung',
            self::METHOD_STRIPE        => 'Stripe',
            self::METHOD_PAYPAL        => 'PayPal',
            default                    => $this->paymentMethod,
        };
    }

    public function getFormattedAmount(): string
    {
        return number_format((float) $this->amount, 2, ',', '.') . ' ' . $this->currency;
    }

    public function __toString(): string
    {
        return $this->getFormattedAmount() . ' – ' . $this->getStatusLabel();
    }
}

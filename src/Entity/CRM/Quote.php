<?php

namespace App\Entity\CRM;

use App\Entity\Core\Tenant;
use App\Entity\Core\User;
use App\Enum\QuoteStatus;
use App\Repository\QuoteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: QuoteRepository::class)]
#[ORM\Table(name: 'quotes')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['tenant_id', 'status'])]
class Quote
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

    #[ORM\ManyToOne(targetEntity: Lead::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Lead $lead = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $createdBy = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $assignedUser = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $quoteNumber = null;

    #[ORM\Column(type: 'string', enumType: QuoteStatus::class, length: 30)]
    private QuoteStatus $status = QuoteStatus::Draft;

    #[ORM\Column(length: 3)]
    private string $currency = 'EUR';

    #[ORM\Column(length: 10)]
    private string $quoteLocale = 'de';

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $validUntil = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $introText = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $termsText = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $footerText = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $internalNotes = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $customerNotes = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $discountAmount = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2, nullable: true)]
    private ?string $discountPercent = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $totalNet = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $totalGross = '0.00';

    #[ORM\Column(length: 100, nullable: true, unique: true)]
    private ?string $publicToken = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $sentAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $acceptedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $rejectedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $publicViewedAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(targetEntity: QuoteItem::class, mappedBy: 'quote', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $items;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->createdAt = new \DateTimeImmutable();
        $this->items = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void { $this->updatedAt = new \DateTimeImmutable(); }

    public function recalculateTotals(): void
    {
        $net = 0.0;
        $tax = 0.0;
        foreach ($this->items as $item) {
            $item->calculateTotals();
            $net += (float) $item->getTotalNet();
            $tax += (float) $item->getTotalTax();
        }
        if ($this->discountAmount !== null) {
            $net -= (float) $this->discountAmount;
        } elseif ($this->discountPercent !== null) {
            $net = $net * (1 - (float) $this->discountPercent / 100);
        }
        $this->totalNet   = number_format($net, 2, '.', '');
        $this->totalGross = number_format($net + $tax, 2, '.', '');
    }

    public function getId(): Uuid { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $t): static { $this->tenant = $t; return $this; }
    public function getCustomer(): ?Customer { return $this->customer; }
    public function setCustomer(?Customer $c): static { $this->customer = $c; return $this; }
    public function getVehicle(): ?Vehicle { return $this->vehicle; }
    public function setVehicle(?Vehicle $v): static { $this->vehicle = $v; return $this; }
    public function getLead(): ?Lead { return $this->lead; }
    public function setLead(?Lead $v): static { $this->lead = $v; return $this; }
    public function getCreatedBy(): ?User { return $this->createdBy; }
    public function setCreatedBy(?User $v): static { $this->createdBy = $v; return $this; }
    public function getAssignedUser(): ?User { return $this->assignedUser; }
    public function setAssignedUser(?User $v): static { $this->assignedUser = $v; return $this; }
    public function getQuoteNumber(): ?string { return $this->quoteNumber; }
    public function setQuoteNumber(?string $n): static { $this->quoteNumber = $n; return $this; }
    public function getStatus(): QuoteStatus { return $this->status; }
    public function setStatus(QuoteStatus $s): static { $this->status = $s; return $this; }
    public function getCurrency(): string { return $this->currency; }
    public function setCurrency(string $v): static { $this->currency = $v; return $this; }
    public function getQuoteLocale(): string { return $this->quoteLocale; }
    public function setQuoteLocale(string $v): static { $this->quoteLocale = $v; return $this; }
    public function getValidUntil(): ?\DateTimeImmutable { return $this->validUntil; }
    public function setValidUntil(?\DateTimeImmutable $d): static { $this->validUntil = $d; return $this; }
    public function getIntroText(): ?string { return $this->introText; }
    public function setIntroText(?string $v): static { $this->introText = $v; return $this; }
    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $n): static { $this->notes = $n; return $this; }
    public function getTermsText(): ?string { return $this->termsText; }
    public function setTermsText(?string $v): static { $this->termsText = $v; return $this; }
    public function getFooterText(): ?string { return $this->footerText; }
    public function setFooterText(?string $v): static { $this->footerText = $v; return $this; }
    public function getInternalNotes(): ?string { return $this->internalNotes; }
    public function setInternalNotes(?string $v): static { $this->internalNotes = $v; return $this; }
    public function getCustomerNotes(): ?string { return $this->customerNotes; }
    public function setCustomerNotes(?string $v): static { $this->customerNotes = $v; return $this; }
    public function getDiscountAmount(): ?string { return $this->discountAmount; }
    public function setDiscountAmount(?string $v): static { $this->discountAmount = $v; return $this; }
    public function getDiscountPercent(): ?string { return $this->discountPercent; }
    public function setDiscountPercent(?string $v): static { $this->discountPercent = $v; return $this; }
    public function getTotalNet(): string { return $this->totalNet; }
    public function getTotalGross(): string { return $this->totalGross; }
    public function getPublicToken(): ?string { return $this->publicToken; }
    public function setPublicToken(?string $v): static { $this->publicToken = $v; return $this; }
    public function getSentAt(): ?\DateTimeImmutable { return $this->sentAt; }
    public function setSentAt(?\DateTimeImmutable $v): static { $this->sentAt = $v; return $this; }
    public function getAcceptedAt(): ?\DateTimeImmutable { return $this->acceptedAt; }
    public function setAcceptedAt(?\DateTimeImmutable $v): static { $this->acceptedAt = $v; return $this; }
    public function getRejectedAt(): ?\DateTimeImmutable { return $this->rejectedAt; }
    public function setRejectedAt(?\DateTimeImmutable $v): static { $this->rejectedAt = $v; return $this; }
    public function getPublicViewedAt(): ?\DateTimeImmutable { return $this->publicViewedAt; }
    public function setPublicViewedAt(?\DateTimeImmutable $v): static { $this->publicViewedAt = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function getItems(): Collection { return $this->items; }

    public function addItem(QuoteItem $item): static
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setQuote($this);
        }
        return $this;
    }

    public function getDisplayTitle(): string
    {
        return sprintf(
            '%s - %s',
            $this->quoteNumber ?? 'Angebot',
            $this->customer?->getDisplayName() ?? 'Ohne Kunde'
        );
    }

    public function __toString(): string { return $this->quoteNumber ?? (string) $this->id; }
}

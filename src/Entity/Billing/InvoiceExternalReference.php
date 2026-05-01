<?php

namespace App\Entity\Billing;

use App\Enum\InvoiceProvider;
use App\Enum\InvoiceSyncStatus;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'invoice_external_references')]
#[ORM\HasLifecycleCallbacks]
class InvoiceExternalReference
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Invoice::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Invoice $invoice = null;

    #[ORM\Column(type: 'string', enumType: InvoiceProvider::class, length: 30)]
    private InvoiceProvider $provider = InvoiceProvider::Lexoffice;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $externalInvoiceId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $externalContactId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $externalDocumentId = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $externalUrl = null;

    #[ORM\Column(type: 'string', enumType: InvoiceSyncStatus::class, length: 30)]
    private InvoiceSyncStatus $syncStatus = InvoiceSyncStatus::NotSynced;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastSyncedAt = null;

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

    public function getId(): ?int { return $this->id; }
    public function getInvoice(): ?Invoice { return $this->invoice; }
    public function setInvoice(?Invoice $i): static { $this->invoice = $i; return $this; }
    public function getProvider(): InvoiceProvider { return $this->provider; }
    public function setProvider(InvoiceProvider $p): static { $this->provider = $p; return $this; }
    public function getExternalInvoiceId(): ?string { return $this->externalInvoiceId; }
    public function setExternalInvoiceId(?string $v): static { $this->externalInvoiceId = $v; return $this; }
    public function getExternalContactId(): ?string { return $this->externalContactId; }
    public function setExternalContactId(?string $v): static { $this->externalContactId = $v; return $this; }
    public function getExternalDocumentId(): ?string { return $this->externalDocumentId; }
    public function setExternalDocumentId(?string $v): static { $this->externalDocumentId = $v; return $this; }
    public function getExternalUrl(): ?string { return $this->externalUrl; }
    public function setExternalUrl(?string $v): static { $this->externalUrl = $v; return $this; }
    public function getSyncStatus(): InvoiceSyncStatus { return $this->syncStatus; }
    public function setSyncStatus(InvoiceSyncStatus $s): static { $this->syncStatus = $s; return $this; }
    public function getLastSyncedAt(): ?\DateTimeImmutable { return $this->lastSyncedAt; }
    public function setLastSyncedAt(?\DateTimeImmutable $v): static { $this->lastSyncedAt = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
}

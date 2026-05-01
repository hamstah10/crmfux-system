<?php

namespace App\Entity\Billing;

use App\Entity\Core\Tenant;
use App\Enum\InvoiceProvider;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'invoice_sync_logs')]
#[ORM\Index(columns: ['tenant_id', 'created_at'])]
class InvoiceSyncLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: Invoice::class, inversedBy: 'syncLogs')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Invoice $invoice = null;

    #[ORM\Column(type: 'string', enumType: InvoiceProvider::class, length: 30)]
    private InvoiceProvider $provider = InvoiceProvider::Internal;

    #[ORM\Column(length: 100)]
    private string $action = '';

    /** success | failed | pending */
    #[ORM\Column(length: 20)]
    private string $status = 'pending';

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $requestPayload = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $responsePayload = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $errorMessage = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $t): static { $this->tenant = $t; return $this; }
    public function getInvoice(): ?Invoice { return $this->invoice; }
    public function setInvoice(?Invoice $i): static { $this->invoice = $i; return $this; }
    public function getProvider(): InvoiceProvider { return $this->provider; }
    public function setProvider(InvoiceProvider $p): static { $this->provider = $p; return $this; }
    public function getAction(): string { return $this->action; }
    public function setAction(string $v): static { $this->action = $v; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $v): static { $this->status = $v; return $this; }
    public function getRequestPayload(): ?array { return $this->requestPayload; }
    public function setRequestPayload(?array $v): static { $this->requestPayload = $v; return $this; }
    public function getResponsePayload(): ?array { return $this->responsePayload; }
    public function setResponsePayload(?array $v): static { $this->responsePayload = $v; return $this; }
    public function getErrorMessage(): ?string { return $this->errorMessage; }
    public function setErrorMessage(?string $v): static { $this->errorMessage = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}

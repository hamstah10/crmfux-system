<?php

namespace App\Entity\Billing;

use App\Entity\Core\Tenant;
use App\Enum\InvoiceProvider;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'invoice_integrations')]
#[ORM\UniqueConstraint(columns: ['tenant_id', 'provider'])]
#[ORM\HasLifecycleCallbacks]
class InvoiceIntegration
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\Column(type: 'string', enumType: InvoiceProvider::class, length: 30)]
    private InvoiceProvider $provider = InvoiceProvider::Lexoffice;

    /** active | inactive | error */
    #[ORM\Column(length: 20)]
    private string $status = 'inactive';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $encryptedCredentials = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $settingsJson = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastSuccessAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastErrorAt = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $lastErrorMessage = null;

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
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $t): static { $this->tenant = $t; return $this; }
    public function getProvider(): InvoiceProvider { return $this->provider; }
    public function setProvider(InvoiceProvider $p): static { $this->provider = $p; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $v): static { $this->status = $v; return $this; }
    public function getEncryptedCredentials(): ?string { return $this->encryptedCredentials; }
    public function setEncryptedCredentials(?string $v): static { $this->encryptedCredentials = $v; return $this; }
    public function getSettingsJson(): ?array { return $this->settingsJson; }
    public function setSettingsJson(?array $v): static { $this->settingsJson = $v; return $this; }
    public function getLastSuccessAt(): ?\DateTimeImmutable { return $this->lastSuccessAt; }
    public function setLastSuccessAt(?\DateTimeImmutable $v): static { $this->lastSuccessAt = $v; return $this; }
    public function getLastErrorAt(): ?\DateTimeImmutable { return $this->lastErrorAt; }
    public function setLastErrorAt(?\DateTimeImmutable $v): static { $this->lastErrorAt = $v; return $this; }
    public function getLastErrorMessage(): ?string { return $this->lastErrorMessage; }
    public function setLastErrorMessage(?string $v): static { $this->lastErrorMessage = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function isActive(): bool { return $this->status === 'active'; }
}

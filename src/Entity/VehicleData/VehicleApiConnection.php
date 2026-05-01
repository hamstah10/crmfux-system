<?php

namespace App\Entity\VehicleData;

use App\Entity\Core\Tenant;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'vehicle_api_connections')]
#[ORM\UniqueConstraint(columns: ['tenant_id'])]
#[ORM\HasLifecycleCallbacks]
class VehicleApiConnection
{
    public const STATUS_NOT_CONFIGURED = 'not_configured';
    public const STATUS_CONNECTED = 'connected';
    public const STATUS_ERROR = 'error';
    public const STATUS_DISABLED = 'disabled';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\Column(length: 255)]
    private string $baseUrl = 'https://verwaltung.tuningfux.de';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $apiTokenEncrypted = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $tokenId = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $contextKey = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $poolKey = null;

    #[ORM\Column(length: 30)]
    private string $status = self::STATUS_NOT_CONFIGURED;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastSuccessAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastErrorAt = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $lastErrorMessage = null;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive = false;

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

    public function getId(): ?int { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $tenant): static { $this->tenant = $tenant; return $this; }
    public function getBaseUrl(): string { return $this->baseUrl; }
    public function setBaseUrl(string $baseUrl): static { $this->baseUrl = rtrim($baseUrl, '/'); return $this; }
    public function getApiTokenEncrypted(): ?string { return $this->apiTokenEncrypted; }
    public function setApiTokenEncrypted(?string $apiTokenEncrypted): static { $this->apiTokenEncrypted = $apiTokenEncrypted; return $this; }
    public function getTokenId(): ?string { return $this->tokenId; }
    public function setTokenId(?string $tokenId): static { $this->tokenId = $tokenId; return $this; }
    public function getContextKey(): ?string { return $this->contextKey; }
    public function setContextKey(?string $contextKey): static { $this->contextKey = $contextKey; return $this; }
    public function getPoolKey(): ?string { return $this->poolKey; }
    public function setPoolKey(?string $poolKey): static { $this->poolKey = $poolKey; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }
    public function getLastSuccessAt(): ?\DateTimeImmutable { return $this->lastSuccessAt; }
    public function setLastSuccessAt(?\DateTimeImmutable $lastSuccessAt): static { $this->lastSuccessAt = $lastSuccessAt; return $this; }
    public function getLastErrorAt(): ?\DateTimeImmutable { return $this->lastErrorAt; }
    public function setLastErrorAt(?\DateTimeImmutable $lastErrorAt): static { $this->lastErrorAt = $lastErrorAt; return $this; }
    public function getLastErrorMessage(): ?string { return $this->lastErrorMessage; }
    public function setLastErrorMessage(?string $lastErrorMessage): static { $this->lastErrorMessage = $lastErrorMessage; return $this; }
    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $isActive): static { $this->isActive = $isActive; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function getMaskedTokenId(): ?string
    {
        if ($this->tokenId === null || $this->tokenId === '') {
            return null;
        }
        if (strlen($this->tokenId) <= 4) {
            return str_repeat('*', strlen($this->tokenId));
        }

        return substr($this->tokenId, 0, 2) . str_repeat('*', max(0, strlen($this->tokenId) - 4)) . substr($this->tokenId, -2);
    }

    public function __toString(): string
    {
        return ($this->tenant?->getName() ?? 'Tenant') . ' - ' . $this->status;
    }
}

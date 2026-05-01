<?php

namespace App\Entity\VehicleData;

use App\Entity\Core\Tenant;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'vehicle_api_cache')]
#[ORM\Index(columns: ['tenant_id'])]
#[ORM\Index(columns: ['cache_key'])]
#[ORM\Index(columns: ['expires_at'])]
#[ORM\HasLifecycleCallbacks]
class VehicleApiCache
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\Column(length: 255)]
    private string $cacheKey = '';

    #[ORM\Column(length: 180)]
    private string $endpoint = '';

    #[ORM\Column(length: 64)]
    private string $paramsHash = '';

    #[ORM\Column(type: 'json')]
    private array $responseJson = [];

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $expiresAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->expiresAt = new \DateTimeImmutable('+1 hour');
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $tenant): static { $this->tenant = $tenant; return $this; }
    public function getCacheKey(): string { return $this->cacheKey; }
    public function setCacheKey(string $cacheKey): static { $this->cacheKey = $cacheKey; return $this; }
    public function getEndpoint(): string { return $this->endpoint; }
    public function setEndpoint(string $endpoint): static { $this->endpoint = $endpoint; return $this; }
    public function getParamsHash(): string { return $this->paramsHash; }
    public function setParamsHash(string $paramsHash): static { $this->paramsHash = $paramsHash; return $this; }
    public function getResponseJson(): array { return $this->responseJson; }
    public function setResponseJson(array $responseJson): static { $this->responseJson = $responseJson; return $this; }
    public function getExpiresAt(): \DateTimeImmutable { return $this->expiresAt; }
    public function setExpiresAt(\DateTimeImmutable $expiresAt): static { $this->expiresAt = $expiresAt; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function isExpired(): bool
    {
        return $this->expiresAt <= new \DateTimeImmutable();
    }
}

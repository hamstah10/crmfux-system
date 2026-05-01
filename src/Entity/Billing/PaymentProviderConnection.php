<?php

namespace App\Entity\Billing;

use App\Entity\Core\Tenant;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'payment_provider_connections')]
#[ORM\HasLifecycleCallbacks]
#[ORM\UniqueConstraint(columns: ['tenant_id', 'provider'])]
class PaymentProviderConnection
{
    const PROVIDER_MANUAL   = 'manual';
    const PROVIDER_STRIPE   = 'stripe';
    const PROVIDER_PAYPAL   = 'paypal';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\Column(length: 30)]
    private string $provider = self::PROVIDER_MANUAL;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive = false;

    /** JSON: api keys, webhook secrets, etc. — encrypt in production */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $credentialsJson = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $webhookSecret = null;

    /** Bank transfer details shown to customer */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $bankDetails = null;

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
    public function setTenant(?Tenant $t): static { $this->tenant = $t; return $this; }

    public function getProvider(): string { return $this->provider; }
    public function setProvider(string $provider): static { $this->provider = $provider; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $isActive): static { $this->isActive = $isActive; return $this; }

    public function getCredentialsJson(): ?array { return $this->credentialsJson; }
    public function setCredentialsJson(?array $credentialsJson): static { $this->credentialsJson = $credentialsJson; return $this; }

    public function getWebhookSecret(): ?string { return $this->webhookSecret; }
    public function setWebhookSecret(?string $webhookSecret): static { $this->webhookSecret = $webhookSecret; return $this; }

    public function getBankDetails(): ?string { return $this->bankDetails; }
    public function setBankDetails(?string $bankDetails): static { $this->bankDetails = $bankDetails; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function getProviderLabel(): string
    {
        return match ($this->provider) {
            self::PROVIDER_MANUAL => 'Manuell / Überweisung',
            self::PROVIDER_STRIPE => 'Stripe',
            self::PROVIDER_PAYPAL => 'PayPal',
            default               => $this->provider,
        };
    }

    public function __toString(): string { return $this->getProviderLabel(); }
}

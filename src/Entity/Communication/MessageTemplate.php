<?php

namespace App\Entity\Communication;

use App\Entity\Core\Tenant;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'message_templates')]
#[ORM\HasLifecycleCallbacks]
class MessageTemplate
{
    const CHANNEL_EMAIL    = 'email';
    const CHANNEL_WHATSAPP = 'whatsapp';
    const CHANNEL_SMS      = 'sms';
    const CHANNEL_INTERNAL = 'internal';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\Column(name: 'key_name', length: 80)]
    private string $key = '';

    #[ORM\Column(length: 150)]
    private string $name = '';

    /** email | whatsapp | sms | internal */
    #[ORM\Column(length: 30)]
    private string $channel = self::CHANNEL_EMAIL;

    #[ORM\Column(type: 'text')]
    private string $message = '';

    #[ORM\Column(type: 'boolean')]
    private bool $isSystemTemplate = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive = true;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $availableVariables = null;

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

    public function getKey(): string { return $this->key; }
    public function setKey(string $key): static { $this->key = $key; return $this; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getChannel(): string { return $this->channel; }
    public function setChannel(string $channel): static { $this->channel = $channel; return $this; }

    public function getMessage(): string { return $this->message; }
    public function setMessage(string $message): static { $this->message = $message; return $this; }

    public function isSystemTemplate(): bool { return $this->isSystemTemplate; }
    public function setIsSystemTemplate(bool $isSystemTemplate): static { $this->isSystemTemplate = $isSystemTemplate; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $isActive): static { $this->isActive = $isActive; return $this; }

    public function getAvailableVariables(): ?array { return $this->availableVariables; }
    public function setAvailableVariables(?array $availableVariables): static { $this->availableVariables = $availableVariables; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function __toString(): string { return $this->name ?: $this->key; }
}

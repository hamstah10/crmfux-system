<?php

namespace App\Entity\Communication;

use App\Entity\Core\Tenant;
use App\Repository\Communication\EmailTemplateRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EmailTemplateRepository::class)]
#[ORM\Table(name: 'email_templates')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['tenant_id', 'key_name'])]
class EmailTemplate
{
    // System template keys
    const KEY_LEAD_RECEIVED             = 'lead_received';
    const KEY_LEAD_FOLLOW_UP            = 'lead_follow_up';
    const KEY_QUOTE_SENT                = 'quote_sent';
    const KEY_QUOTE_REMINDER            = 'quote_reminder';
    const KEY_APPOINTMENT_CONFIRMATION  = 'appointment_confirmation';
    const KEY_APPOINTMENT_REMINDER      = 'appointment_reminder';
    const KEY_ORDER_COMPLETED           = 'order_completed';
    const KEY_INVOICE_CREATED           = 'invoice_created';
    const KEY_INVOICE_PAYMENT_REMINDER  = 'invoice_payment_reminder';
    const KEY_INVOICE_OVERDUE           = 'invoice_overdue';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    /** null = global system template, set = tenant-specific override */
    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\Column(name: 'key_name', length: 80)]
    private string $key = '';

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\Column(length: 255)]
    private string $subject = '';

    #[ORM\Column(length: 10)]
    private string $locale = 'de';

    #[ORM\Column(type: 'text')]
    private string $body = '';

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

    public function getSubject(): string { return $this->subject; }
    public function setSubject(string $subject): static { $this->subject = $subject; return $this; }
    public function getLocale(): string { return $this->locale; }
    public function setLocale(string $locale): static { $this->locale = $locale; return $this; }

    public function getBody(): string { return $this->body; }
    public function setBody(string $body): static { $this->body = $body; return $this; }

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

<?php

namespace App\Entity\Communication;

use App\Entity\Core\Tenant;
use App\Repository\Communication\AutomationJobRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AutomationJobRepository::class)]
#[ORM\Table(name: 'automation_jobs')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['tenant_id', 'status', 'scheduled_at'])]
class AutomationJob
{
    const STATUS_PENDING    = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_DONE       = 'done';
    const STATUS_FAILED     = 'failed';
    const STATUS_CANCELLED  = 'cancelled';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: AutomationRule::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?AutomationRule $rule = null;

    /** Fully-qualified class name of the entity that triggered this job */
    #[ORM\Column(length: 150)]
    private string $entityType = '';

    /** Primary key of the triggering entity */
    #[ORM\Column(type: 'integer')]
    private int $entityId = 0;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $scheduledAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $executedAt = null;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $errorMessage = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $payloadJson = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt   = new \DateTimeImmutable();
        $this->scheduledAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $tenant): static { $this->tenant = $tenant; return $this; }

    public function getRule(): ?AutomationRule { return $this->rule; }
    public function setRule(?AutomationRule $rule): static { $this->rule = $rule; return $this; }

    public function getEntityType(): string { return $this->entityType; }
    public function setEntityType(string $entityType): static { $this->entityType = $entityType; return $this; }

    public function getEntityId(): int { return $this->entityId; }
    public function setEntityId(int $entityId): static { $this->entityId = $entityId; return $this; }

    public function getScheduledAt(): \DateTimeImmutable { return $this->scheduledAt; }
    public function setScheduledAt(\DateTimeImmutable $scheduledAt): static { $this->scheduledAt = $scheduledAt; return $this; }

    public function getExecutedAt(): ?\DateTimeImmutable { return $this->executedAt; }
    public function setExecutedAt(?\DateTimeImmutable $executedAt): static { $this->executedAt = $executedAt; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getErrorMessage(): ?string { return $this->errorMessage; }
    public function setErrorMessage(?string $errorMessage): static { $this->errorMessage = $errorMessage; return $this; }

    public function getPayloadJson(): ?array { return $this->payloadJson; }
    public function setPayloadJson(?array $payloadJson): static { $this->payloadJson = $payloadJson; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function isPending(): bool { return $this->status === self::STATUS_PENDING; }
    public function isDone(): bool    { return $this->status === self::STATUS_DONE; }
    public function isFailed(): bool  { return $this->status === self::STATUS_FAILED; }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING    => 'Ausstehend',
            self::STATUS_PROCESSING => 'In Bearbeitung',
            self::STATUS_DONE       => 'Erledigt',
            self::STATUS_FAILED     => 'Fehlgeschlagen',
            self::STATUS_CANCELLED  => 'Abgebrochen',
            default => $this->status,
        };
    }
}

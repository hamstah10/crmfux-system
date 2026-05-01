<?php

namespace App\Entity\CRM;

use App\Entity\Core\Tenant;
use App\Entity\Core\User;
use App\Enum\AppointmentStatus;
use App\Enum\AppointmentType;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'appointments')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['tenant_id', 'scheduled_at'])]
class Appointment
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

    #[ORM\ManyToOne(targetEntity: Order::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Order $order = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $assignedUser = null;

    #[ORM\Column(length: 255)]
    private string $title = '';

    #[ORM\Column(type: 'string', enumType: AppointmentType::class, length: 30)]
    private AppointmentType $type = AppointmentType::Consultation;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $scheduledAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $endsAt = null;

    #[ORM\Column(type: 'integer', options: ['default' => 60])]
    private int $durationMinutes = 60;

    #[ORM\Column(type: 'string', enumType: AppointmentStatus::class, length: 30)]
    private AppointmentStatus $status = AppointmentStatus::Scheduled;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $location = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $reminderAt = null;

    #[ORM\Column(type: 'boolean')]
    private bool $isReminderSent = false;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->scheduledAt = new \DateTimeImmutable('+1 day');
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void { $this->updatedAt = new \DateTimeImmutable(); }

    public function getId(): Uuid { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $t): static { $this->tenant = $t; return $this; }
    public function getCustomer(): ?Customer { return $this->customer; }
    public function setCustomer(?Customer $c): static { $this->customer = $c; return $this; }
    public function getVehicle(): ?Vehicle { return $this->vehicle; }
    public function setVehicle(?Vehicle $v): static { $this->vehicle = $v; return $this; }
    public function getLead(): ?Lead { return $this->lead; }
    public function setLead(?Lead $l): static { $this->lead = $l; return $this; }
    public function getOrder(): ?Order { return $this->order; }
    public function setOrder(?Order $o): static { $this->order = $o; return $this; }
    public function getAssignedUser(): ?User { return $this->assignedUser; }
    public function setAssignedUser(?User $u): static { $this->assignedUser = $u; return $this; }
    public function getTitle(): string { return $this->title; }
    public function setTitle(string $v): static { $this->title = $v; return $this; }
    public function getType(): AppointmentType { return $this->type; }
    public function setType(AppointmentType $v): static { $this->type = $v; return $this; }
    public function getScheduledAt(): \DateTimeImmutable { return $this->scheduledAt; }
    public function setScheduledAt(\DateTimeImmutable $v): static { $this->scheduledAt = $v; return $this; }
    public function getStartsAt(): \DateTimeImmutable { return $this->scheduledAt; }
    public function setStartsAt(\DateTimeImmutable $v): static { $this->scheduledAt = $v; return $this; }
    public function getEndsAt(): ?\DateTimeImmutable { return $this->endsAt; }
    public function setEndsAt(?\DateTimeImmutable $v): static { $this->endsAt = $v; return $this; }
    public function getDurationMinutes(): int { return $this->durationMinutes; }
    public function setDurationMinutes(int $v): static { $this->durationMinutes = $v; return $this; }
    public function getStatus(): AppointmentStatus { return $this->status; }
    public function setStatus(AppointmentStatus $v): static { $this->status = $v; return $this; }
    public function getLocation(): ?string { return $this->location; }
    public function setLocation(?string $v): static { $this->location = $v; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): static { $this->description = $v; return $this; }
    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $v): static { $this->notes = $v; return $this; }
    public function getReminderAt(): ?\DateTimeImmutable { return $this->reminderAt; }
    public function setReminderAt(?\DateTimeImmutable $v): static { $this->reminderAt = $v; return $this; }
    public function isReminderSent(): bool { return $this->isReminderSent; }
    public function setIsReminderSent(bool $v): static { $this->isReminderSent = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function __toString(): string
    {
        return $this->title . ' – ' . $this->scheduledAt->format('d.m.Y H:i');
    }
}

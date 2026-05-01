<?php

namespace App\Entity\Communication;

use App\Entity\Core\Tenant;
use App\Repository\Communication\AutomationRuleRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AutomationRuleRepository::class)]
#[ORM\Table(name: 'automation_rules')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['tenant_id', 'is_active'])]
class AutomationRule
{
    const TRIGGER_LEAD_CREATED              = 'lead_created';
    const TRIGGER_QUOTE_SENT                = 'quote_sent';
    const TRIGGER_QUOTE_NOT_ACCEPTED        = 'quote_not_accepted_after_x_days';
    const TRIGGER_APPOINTMENT_CREATED       = 'appointment_created';
    const TRIGGER_APPOINTMENT_BEFORE        = 'appointment_before_x_hours';
    const TRIGGER_INVOICE_CREATED           = 'invoice_created';
    const TRIGGER_INVOICE_DUE_SOON          = 'invoice_due_soon';
    const TRIGGER_INVOICE_OVERDUE           = 'invoice_overdue';
    const TRIGGER_ORDER_COMPLETED           = 'order_completed';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\Column(length: 80)]
    private string $triggerKey = '';

    /** Delay in minutes after the trigger event */
    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $delayMinutes = null;

    /** email | whatsapp | sms | internal */
    #[ORM\Column(length: 30)]
    private string $channel = 'email';

    #[ORM\ManyToOne(targetEntity: EmailTemplate::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?EmailTemplate $template = null;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive = true;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $conditionsJson = null;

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

    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getTriggerKey(): string { return $this->triggerKey; }
    public function setTriggerKey(string $triggerKey): static { $this->triggerKey = $triggerKey; return $this; }

    public function getDelayMinutes(): ?int { return $this->delayMinutes; }
    public function setDelayMinutes(?int $delayMinutes): static { $this->delayMinutes = $delayMinutes; return $this; }

    public function getChannel(): string { return $this->channel; }
    public function setChannel(string $channel): static { $this->channel = $channel; return $this; }

    public function getTemplate(): ?EmailTemplate { return $this->template; }
    public function setTemplate(?EmailTemplate $template): static { $this->template = $template; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $isActive): static { $this->isActive = $isActive; return $this; }

    public function getConditionsJson(): ?array { return $this->conditionsJson; }
    public function setConditionsJson(?array $conditionsJson): static { $this->conditionsJson = $conditionsJson; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function getTriggerLabel(): string
    {
        return match ($this->triggerKey) {
            self::TRIGGER_LEAD_CREATED        => 'Lead erstellt',
            self::TRIGGER_QUOTE_SENT          => 'Angebot gesendet',
            self::TRIGGER_QUOTE_NOT_ACCEPTED  => 'Angebot nicht angenommen (X Tage)',
            self::TRIGGER_APPOINTMENT_CREATED => 'Termin erstellt',
            self::TRIGGER_APPOINTMENT_BEFORE  => 'Termin in X Stunden',
            self::TRIGGER_INVOICE_CREATED     => 'Rechnung erstellt',
            self::TRIGGER_INVOICE_DUE_SOON    => 'Rechnung bald fällig',
            self::TRIGGER_INVOICE_OVERDUE     => 'Rechnung überfällig',
            self::TRIGGER_ORDER_COMPLETED     => 'Auftrag abgeschlossen',
            default => $this->triggerKey,
        };
    }

    public function __toString(): string { return $this->name; }
}

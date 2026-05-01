<?php

namespace App\Entity\Widget;

use App\Entity\Core\Tenant;
use App\Entity\CRM\Lead;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'widget_submissions')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['tenant_id'])]
#[ORM\Index(columns: ['status'])]
#[ORM\Index(columns: ['ip_address'])]
class WidgetSubmission
{
    const STATUS_RECEIVED = 'received';
    const STATUS_LEAD_CREATED = 'lead_created';
    const STATUS_FAILED = 'failed';
    const STATUS_SPAM = 'spam';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: WidgetConfig::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?WidgetConfig $widgetConfig = null;

    #[ORM\ManyToOne(targetEntity: Lead::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Lead $lead = null;

    #[ORM\Column(length: 30)]
    private string $status = self::STATUS_RECEIVED;

    #[ORM\Column(type: 'json')]
    private array $payload = [];

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $vehicleSelection = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $stageSelection = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $sourceUrl = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $referrerUrl = null;

    #[ORM\Column(length: 45, nullable: true)]
    private ?string $ipAddress = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column(type: 'boolean')]
    private bool $privacyAccepted = false;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $privacyAcceptedAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $tenant): static { $this->tenant = $tenant; return $this; }

    public function getWidgetConfig(): ?WidgetConfig { return $this->widgetConfig; }
    public function setWidgetConfig(?WidgetConfig $widgetConfig): static { $this->widgetConfig = $widgetConfig; return $this; }

    public function getLead(): ?Lead { return $this->lead; }
    public function setLead(?Lead $lead): static { $this->lead = $lead; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getPayload(): array { return $this->payload; }
    public function setPayload(array $payload): static { $this->payload = $payload; return $this; }

    public function getVehicleSelection(): ?array { return $this->vehicleSelection; }
    public function setVehicleSelection(?array $vehicleSelection): static { $this->vehicleSelection = $vehicleSelection; return $this; }

    public function getStageSelection(): ?array { return $this->stageSelection; }
    public function setStageSelection(?array $stageSelection): static { $this->stageSelection = $stageSelection; return $this; }

    public function getSourceUrl(): ?string { return $this->sourceUrl; }
    public function setSourceUrl(?string $sourceUrl): static { $this->sourceUrl = $sourceUrl; return $this; }

    public function getReferrerUrl(): ?string { return $this->referrerUrl; }
    public function setReferrerUrl(?string $referrerUrl): static { $this->referrerUrl = $referrerUrl; return $this; }

    public function getIpAddress(): ?string { return $this->ipAddress; }
    public function setIpAddress(?string $ipAddress): static { $this->ipAddress = $ipAddress; return $this; }

    public function getUserAgent(): ?string { return $this->userAgent; }
    public function setUserAgent(?string $userAgent): static { $this->userAgent = $userAgent; return $this; }

    public function isPrivacyAccepted(): bool { return $this->privacyAccepted; }
    public function setPrivacyAccepted(bool $privacyAccepted): static { $this->privacyAccepted = $privacyAccepted; return $this; }

    public function getPrivacyAcceptedAt(): ?\DateTimeImmutable { return $this->privacyAcceptedAt; }
    public function setPrivacyAcceptedAt(?\DateTimeImmutable $privacyAcceptedAt): static { $this->privacyAcceptedAt = $privacyAcceptedAt; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_RECEIVED     => 'Empfangen',
            self::STATUS_LEAD_CREATED => 'Lead erstellt',
            self::STATUS_FAILED       => 'Fehlgeschlagen',
            self::STATUS_SPAM         => 'Spam',
            default => $this->status,
        };
    }
}

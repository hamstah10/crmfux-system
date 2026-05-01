<?php

namespace App\Entity\Analytics;

use App\Entity\Core\Tenant;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'tracking_events')]
#[ORM\Index(columns: ['tenant_id', 'event_name', 'created_at'], name: 'idx_tracking_lookup')]
class TrackingEvent
{
    const EVENT_WIDGET_VIEWED      = 'widget_viewed';
    const EVENT_WIDGET_SUBMITTED   = 'widget_submitted';
    const EVENT_LEAD_CREATED       = 'lead_created';
    const EVENT_QUOTE_CREATED      = 'quote_created';
    const EVENT_QUOTE_ACCEPTED     = 'quote_accepted';
    const EVENT_ORDER_CREATED      = 'order_created';
    const EVENT_INVOICE_CREATED    = 'invoice_created';
    const EVENT_PAYMENT_PAID       = 'payment_paid';
    const EVENT_API_ENGINE_SELECTED = 'api_engine_selected';
    const EVENT_API_STAGE_SELECTED  = 'api_stage_selected';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Tenant $tenant = null;

    #[ORM\Column(length: 80)]
    private string $eventName = '';

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $entityType = null;

    #[ORM\Column(length: 36, nullable: true)]
    private ?string $entityId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $source = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $payloadJson = null;

    #[ORM\Column(length: 45, nullable: true)]
    private ?string $ipAddress = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $t): static { $this->tenant = $t; return $this; }
    public function getEventName(): string { return $this->eventName; }
    public function setEventName(string $e): static { $this->eventName = $e; return $this; }
    public function getEntityType(): ?string { return $this->entityType; }
    public function setEntityType(?string $t): static { $this->entityType = $t; return $this; }
    public function getEntityId(): ?string { return $this->entityId; }
    public function setEntityId(?string $i): static { $this->entityId = $i; return $this; }
    public function getSource(): ?string { return $this->source; }
    public function setSource(?string $s): static { $this->source = $s; return $this; }
    public function getPayloadJson(): ?array { return $this->payloadJson; }
    public function setPayloadJson(?array $p): static { $this->payloadJson = $p; return $this; }
    public function getIpAddress(): ?string { return $this->ipAddress; }
    public function setIpAddress(?string $ip): static { $this->ipAddress = $ip; return $this; }
    public function getUserAgent(): ?string { return $this->userAgent; }
    public function setUserAgent(?string $ua): static { $this->userAgent = $ua; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}

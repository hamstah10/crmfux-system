<?php

namespace App\Entity\VehicleData;

use App\Entity\Core\Tenant;
use App\Entity\CRM\Lead;
use App\Entity\CRM\Quote;
use App\Entity\CRM\Vehicle;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'api_vehicle_references')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['tenant_id'])]
class ApiVehicleReference
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: Vehicle::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Vehicle $vehicle = null;

    #[ORM\ManyToOne(targetEntity: Lead::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Lead $lead = null;

    #[ORM\ManyToOne(targetEntity: Quote::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Quote $quote = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $externalTypeId = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $externalBrandId = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $externalSeriesId = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $externalModelId = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $externalEngineId = null;

    #[ORM\Column(length: 50)]
    private string $source = 'tuningfux';

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $contextKey = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $poolKey = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $rawData = null;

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
    public function getVehicle(): ?Vehicle { return $this->vehicle; }
    public function setVehicle(?Vehicle $vehicle): static { $this->vehicle = $vehicle; return $this; }
    public function getLead(): ?Lead { return $this->lead; }
    public function setLead(?Lead $lead): static { $this->lead = $lead; return $this; }
    public function getQuote(): ?Quote { return $this->quote; }
    public function setQuote(?Quote $quote): static { $this->quote = $quote; return $this; }
    public function getExternalTypeId(): ?string { return $this->externalTypeId; }
    public function setExternalTypeId(?string $externalTypeId): static { $this->externalTypeId = $externalTypeId; return $this; }
    public function getExternalBrandId(): ?string { return $this->externalBrandId; }
    public function setExternalBrandId(?string $externalBrandId): static { $this->externalBrandId = $externalBrandId; return $this; }
    public function getExternalSeriesId(): ?string { return $this->externalSeriesId; }
    public function setExternalSeriesId(?string $externalSeriesId): static { $this->externalSeriesId = $externalSeriesId; return $this; }
    public function getExternalModelId(): ?string { return $this->externalModelId; }
    public function setExternalModelId(?string $externalModelId): static { $this->externalModelId = $externalModelId; return $this; }
    public function getExternalEngineId(): ?string { return $this->externalEngineId; }
    public function setExternalEngineId(?string $externalEngineId): static { $this->externalEngineId = $externalEngineId; return $this; }
    public function getSource(): string { return $this->source; }
    public function setSource(string $source): static { $this->source = $source; return $this; }
    public function getContextKey(): ?string { return $this->contextKey; }
    public function setContextKey(?string $contextKey): static { $this->contextKey = $contextKey; return $this; }
    public function getPoolKey(): ?string { return $this->poolKey; }
    public function setPoolKey(?string $poolKey): static { $this->poolKey = $poolKey; return $this; }
    public function getRawData(): ?array { return $this->rawData; }
    public function setRawData(?array $rawData): static { $this->rawData = $rawData; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
}

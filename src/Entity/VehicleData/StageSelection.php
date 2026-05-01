<?php

namespace App\Entity\VehicleData;

use App\Entity\Core\Tenant;
use App\Entity\CRM\Lead;
use App\Entity\CRM\Quote;
use App\Entity\CRM\Vehicle;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'stage_selections')]
#[ORM\Index(columns: ['tenant_id'])]
#[ORM\HasLifecycleCallbacks]
class StageSelection
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: Lead::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Lead $lead = null;

    #[ORM\ManyToOne(targetEntity: Vehicle::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Vehicle $vehicle = null;

    #[ORM\ManyToOne(targetEntity: Quote::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Quote $quote = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $externalStageId = null;

    #[ORM\Column(length: 150)]
    private string $stageName = '';

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $stageKey = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $stockHp = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $stockNm = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $tunedHp = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $tunedNm = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $powerGainHp = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $torqueGainNm = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $priceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $priceGross = null;

    #[ORM\Column(length: 3)]
    private string $currency = 'EUR';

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
    public function getLead(): ?Lead { return $this->lead; }
    public function setLead(?Lead $lead): static { $this->lead = $lead; return $this; }
    public function getVehicle(): ?Vehicle { return $this->vehicle; }
    public function setVehicle(?Vehicle $vehicle): static { $this->vehicle = $vehicle; return $this; }
    public function getQuote(): ?Quote { return $this->quote; }
    public function setQuote(?Quote $quote): static { $this->quote = $quote; return $this; }
    public function getExternalStageId(): ?string { return $this->externalStageId; }
    public function setExternalStageId(?string $externalStageId): static { $this->externalStageId = $externalStageId; return $this; }
    public function getStageName(): string { return $this->stageName; }
    public function setStageName(string $stageName): static { $this->stageName = $stageName; return $this; }
    public function getStageKey(): ?string { return $this->stageKey; }
    public function setStageKey(?string $stageKey): static { $this->stageKey = $stageKey; return $this; }
    public function getStockHp(): ?int { return $this->stockHp; }
    public function setStockHp(?int $stockHp): static { $this->stockHp = $stockHp; return $this; }
    public function getStockNm(): ?int { return $this->stockNm; }
    public function setStockNm(?int $stockNm): static { $this->stockNm = $stockNm; return $this; }
    public function getTunedHp(): ?int { return $this->tunedHp; }
    public function setTunedHp(?int $tunedHp): static { $this->tunedHp = $tunedHp; return $this; }
    public function getTunedNm(): ?int { return $this->tunedNm; }
    public function setTunedNm(?int $tunedNm): static { $this->tunedNm = $tunedNm; return $this; }
    public function getPowerGainHp(): ?int { return $this->powerGainHp; }
    public function setPowerGainHp(?int $powerGainHp): static { $this->powerGainHp = $powerGainHp; return $this; }
    public function getTorqueGainNm(): ?int { return $this->torqueGainNm; }
    public function setTorqueGainNm(?int $torqueGainNm): static { $this->torqueGainNm = $torqueGainNm; return $this; }
    public function getPriceNet(): ?string { return $this->priceNet; }
    public function setPriceNet(?string $priceNet): static { $this->priceNet = $priceNet; return $this; }
    public function getPriceGross(): ?string { return $this->priceGross; }
    public function setPriceGross(?string $priceGross): static { $this->priceGross = $priceGross; return $this; }
    public function getCurrency(): string { return $this->currency; }
    public function setCurrency(string $currency): static { $this->currency = $currency; return $this; }
    public function getRawData(): ?array { return $this->rawData; }
    public function setRawData(?array $rawData): static { $this->rawData = $rawData; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function __toString(): string
    {
        return $this->stageName;
    }
}

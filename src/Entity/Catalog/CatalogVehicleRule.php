<?php

namespace App\Entity\Catalog;

use App\Entity\Core\Tenant;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'catalog_vehicle_rules')]
#[ORM\HasLifecycleCallbacks]
class CatalogVehicleRule
{
    public const RULE_INCLUDE = 'include';
    public const RULE_EXCLUDE = 'exclude';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: CatalogItem::class, inversedBy: 'vehicleRules')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?CatalogItem $catalogItem = null;

    #[ORM\Column(length: 30)]
    private string $ruleType = self::RULE_INCLUDE;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $vehicleType = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $brand = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $model = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $fuelType = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $gearboxType = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $stage = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $minHp = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $maxHp = null;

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
    public function setTenant(?Tenant $v): static { $this->tenant = $v; return $this; }
    public function getCatalogItem(): ?CatalogItem { return $this->catalogItem; }
    public function setCatalogItem(?CatalogItem $v): static { $this->catalogItem = $v; return $this; }
    public function getRuleType(): string { return $this->ruleType; }
    public function setRuleType(string $v): static { $this->ruleType = $v; return $this; }
    public function getVehicleType(): ?string { return $this->vehicleType; }
    public function setVehicleType(?string $v): static { $this->vehicleType = $v; return $this; }
    public function getBrand(): ?string { return $this->brand; }
    public function setBrand(?string $v): static { $this->brand = $v; return $this; }
    public function getModel(): ?string { return $this->model; }
    public function setModel(?string $v): static { $this->model = $v; return $this; }
    public function getFuelType(): ?string { return $this->fuelType; }
    public function setFuelType(?string $v): static { $this->fuelType = $v; return $this; }
    public function getGearboxType(): ?string { return $this->gearboxType; }
    public function setGearboxType(?string $v): static { $this->gearboxType = $v; return $this; }
    public function getStage(): ?string { return $this->stage; }
    public function setStage(?string $v): static { $this->stage = $v; return $this; }
    public function getMinHp(): ?int { return $this->minHp; }
    public function setMinHp(?int $v): static { $this->minHp = $v; return $this; }
    public function getMaxHp(): ?int { return $this->maxHp; }
    public function setMaxHp(?int $v): static { $this->maxHp = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    // Legacy compatibility for old rule fields
    public function getMake(): ?string { return $this->brand; }
    public function setMake(?string $v): static { $this->brand = $v; return $this; }
    public function getYearFrom(): ?int { return null; }
    public function setYearFrom(?int $v): static { return $this; }
    public function getYearTo(): ?int { return null; }
    public function setYearTo(?int $v): static { return $this; }
    public function getEngineType(): ?string { return $this->vehicleType; }
    public function setEngineType(?string $v): static { $this->vehicleType = $v; return $this; }
    public function getNotes(): ?string { return null; }
    public function setNotes(?string $v): static { return $this; }
}

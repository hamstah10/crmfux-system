<?php

namespace App\Entity\CRM;

use App\Entity\Core\Tenant;
use App\Repository\VehicleRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: VehicleRepository::class)]
#[ORM\Table(name: 'vehicles')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['tenant_id'])]
class Vehicle
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: Customer::class, inversedBy: 'vehicles')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Customer $customer = null;

    // Fahrzeugidentifikation
    #[ORM\Column(length: 100)]
    private string $make = '';

    #[ORM\Column(length: 100)]
    private string $model = '';

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $generation = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $series = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $engine = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $year = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $constructionDate = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $firstRegistration = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $vin = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $licensePlate = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $mileage = null;

    // Technische Daten
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $engineCode = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $engineDisplacement = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $fuelType = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $gearboxType = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $driveType = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $transmissionCode = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $emissionStandard = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $emissionClass = null;

    // ECU
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $ecuManufacturer = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $ecuType = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $ecuSoftwareVersion = null;

    // Serienleistung
    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $horsePower = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $torqueNm = null;

    // Tuning-Leistung
    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $tunedHp = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $tunedNm = null;

    // Tuning-Konfiguration
    #[ORM\Column(length: 30, nullable: true)]
    private ?string $stage = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $serviceType = null;

    // API-Daten
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $apiSource = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $apiVehicleId = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $apiRawData = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void { $this->updatedAt = new \DateTimeImmutable(); }

    public function getId(): Uuid { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $v): static { $this->tenant = $v; return $this; }
    public function getCustomer(): ?Customer { return $this->customer; }
    public function setCustomer(?Customer $v): static { $this->customer = $v; return $this; }
    public function getMake(): string { return $this->make; }
    public function setMake(string $v): static { $this->make = $v; return $this; }
    public function getBrand(): string { return $this->make; }
    public function setBrand(string $v): static { $this->make = $v; return $this; }
    public function getModel(): string { return $this->model; }
    public function setModel(string $v): static { $this->model = $v; return $this; }
    public function getGeneration(): ?string { return $this->generation; }
    public function setGeneration(?string $v): static { $this->generation = $v; return $this; }
    public function getSeries(): ?string { return $this->series; }
    public function setSeries(?string $v): static { $this->series = $v; return $this; }
    public function getEngine(): ?string { return $this->engine; }
    public function setEngine(?string $v): static { $this->engine = $v; return $this; }
    public function getYear(): ?int { return $this->year; }
    public function setYear(?int $v): static { $this->year = $v; return $this; }
    public function getConstructionDate(): ?\DateTimeImmutable { return $this->constructionDate; }
    public function setConstructionDate(?\DateTimeImmutable $v): static { $this->constructionDate = $v; return $this; }
    public function getFirstRegistration(): ?\DateTimeImmutable { return $this->firstRegistration; }
    public function setFirstRegistration(?\DateTimeImmutable $v): static { $this->firstRegistration = $v; return $this; }
    public function getVin(): ?string { return $this->vin; }
    public function setVin(?string $v): static { $this->vin = $v; return $this; }
    public function getLicensePlate(): ?string { return $this->licensePlate; }
    public function setLicensePlate(?string $v): static { $this->licensePlate = $v; return $this; }
    public function getMileage(): ?int { return $this->mileage; }
    public function setMileage(?int $v): static { $this->mileage = $v; return $this; }
    public function getEngineCode(): ?string { return $this->engineCode; }
    public function setEngineCode(?string $v): static { $this->engineCode = $v; return $this; }
    public function getEngineDisplacement(): ?int { return $this->engineDisplacement; }
    public function setEngineDisplacement(?int $v): static { $this->engineDisplacement = $v; return $this; }
    public function getFuelType(): ?string { return $this->fuelType; }
    public function setFuelType(?string $v): static { $this->fuelType = $v; return $this; }
    public function getGearboxType(): ?string { return $this->gearboxType; }
    public function setGearboxType(?string $v): static { $this->gearboxType = $v; return $this; }
    public function getDriveType(): ?string { return $this->driveType; }
    public function setDriveType(?string $v): static { $this->driveType = $v; return $this; }
    public function getTransmissionCode(): ?string { return $this->transmissionCode; }
    public function setTransmissionCode(?string $v): static { $this->transmissionCode = $v; return $this; }
    public function getEmissionStandard(): ?string { return $this->emissionStandard; }
    public function setEmissionStandard(?string $v): static { $this->emissionStandard = $v; return $this; }
    public function getEmissionClass(): ?string { return $this->emissionClass; }
    public function setEmissionClass(?string $v): static { $this->emissionClass = $v; return $this; }
    public function getEcuManufacturer(): ?string { return $this->ecuManufacturer; }
    public function setEcuManufacturer(?string $v): static { $this->ecuManufacturer = $v; return $this; }
    public function getEcuType(): ?string { return $this->ecuType; }
    public function setEcuType(?string $v): static { $this->ecuType = $v; return $this; }
    public function getEcuSoftwareVersion(): ?string { return $this->ecuSoftwareVersion; }
    public function setEcuSoftwareVersion(?string $v): static { $this->ecuSoftwareVersion = $v; return $this; }
    public function getHorsePower(): ?int { return $this->horsePower; }
    public function setHorsePower(?int $v): static { $this->horsePower = $v; return $this; }
    public function getStockHp(): ?int { return $this->horsePower; }
    public function setStockHp(?int $v): static { $this->horsePower = $v; return $this; }
    public function getTorqueNm(): ?int { return $this->torqueNm; }
    public function setTorqueNm(?int $v): static { $this->torqueNm = $v; return $this; }
    public function getStockNm(): ?int { return $this->torqueNm; }
    public function setStockNm(?int $v): static { $this->torqueNm = $v; return $this; }
    public function getTunedHp(): ?int { return $this->tunedHp; }
    public function setTunedHp(?int $v): static { $this->tunedHp = $v; return $this; }
    public function getTunedNm(): ?int { return $this->tunedNm; }
    public function setTunedNm(?int $v): static { $this->tunedNm = $v; return $this; }
    public function getStage(): ?string { return $this->stage; }
    public function setStage(?string $v): static { $this->stage = $v; return $this; }
    public function getServiceType(): ?string { return $this->serviceType; }
    public function setServiceType(?string $v): static { $this->serviceType = $v; return $this; }
    public function getApiSource(): ?string { return $this->apiSource; }
    public function setApiSource(?string $v): static { $this->apiSource = $v; return $this; }
    public function getApiVehicleId(): ?string { return $this->apiVehicleId; }
    public function setApiVehicleId(?string $v): static { $this->apiVehicleId = $v; return $this; }
    public function getApiRawData(): ?array { return $this->apiRawData; }
    public function setApiRawData(?array $v): static { $this->apiRawData = $v; return $this; }
    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $v): static { $this->notes = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function getDisplayName(): string
    {
        return trim($this->make . ' ' . $this->model . ($this->year ? ' (' . $this->year . ')' : ''));
    }

    public function getVehicleSummary(): string
    {
        return trim(sprintf('%s %s %s', $this->make, $this->model, $this->engine ?? ''));
    }

    public function getPerformanceSummary(): string
    {
        $stock = trim(sprintf('%s PS / %s Nm', $this->horsePower ?? '-', $this->torqueNm ?? '-'));
        $tuned = trim(sprintf('%s PS / %s Nm', $this->tunedHp ?? '-', $this->tunedNm ?? '-'));
        return $stock . ' -> ' . $tuned;
    }

    public function __toString(): string { return $this->getDisplayName(); }
}

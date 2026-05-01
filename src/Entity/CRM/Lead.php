<?php

namespace App\Entity\CRM;

use App\Entity\Core\Tenant;
use App\Entity\Core\User;
use App\Enum\LeadSourceModule;
use App\Enum\LeadStatus;
use App\Repository\LeadRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: LeadRepository::class)]
#[ORM\Table(name: 'leads')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['tenant_id', 'status'])]
#[ORM\Index(columns: ['source_module'], name: 'leads_source_module_idx')]
#[ORM\Index(columns: ['ip_address'], name: 'leads_ip_address_idx')]
class Lead
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: Customer::class, inversedBy: 'leads')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Customer $customer = null;

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Customer $convertedCustomer = null;

    #[ORM\ManyToOne(targetEntity: Vehicle::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Vehicle $convertedVehicle = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $assignedUser = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $leadNumber = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $salutation = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $firstName = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $lastName = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $companyName = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $mobile = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $source = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $sourceDetail = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $campaign = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $referrerUrl = null;

    #[ORM\Column(length: 50, nullable: true, enumType: LeadSourceModule::class)]
    private ?LeadSourceModule $sourceModule = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $sourceComponent = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $payload = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $utmSource = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $utmMedium = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $utmCampaign = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $utmTerm = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $utmContent = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $ipAddress = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $internalNotes = null;

    #[ORM\Column(type: 'boolean')]
    private bool $privacyAccepted = false;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $privacyAcceptedAt = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $preferredContactMethod = null;

    // Adresse
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $street = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $houseNumber = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $postalCode = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $city = null;

    #[ORM\Column(length: 3)]
    private string $country = 'DE';

    // Fahrzeuginteresse
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $vehicleMake = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $vehicleModel = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $vehicleGeneration = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $vehicleEngine = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $vehicleYear = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $vehicleFuelType = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $vehicleGearbox = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $vehicleVin = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $vehicleLicensePlate = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $vehicleMileage = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $stockHp = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $stockNm = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $tunedHp = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $tunedNm = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $apiVehicleId = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $apiRawData = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $requestedStage = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $requestedService = null;

    #[ORM\Column(type: 'string', enumType: LeadStatus::class, length: 30)]
    private LeadStatus $status = LeadStatus::New;

    #[ORM\Column(length: 20)]
    private string $priority = 'normal';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $budget = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $lostReason = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastContactAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $nextFollowUpAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $qualifiedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $convertedAt = null;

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
    public function getConvertedCustomer(): ?Customer { return $this->convertedCustomer; }
    public function setConvertedCustomer(?Customer $v): static { $this->convertedCustomer = $v; return $this; }
    public function getConvertedVehicle(): ?Vehicle { return $this->convertedVehicle; }
    public function setConvertedVehicle(?Vehicle $v): static { $this->convertedVehicle = $v; return $this; }
    public function getAssignedUser(): ?User { return $this->assignedUser; }
    public function setAssignedUser(?User $v): static { $this->assignedUser = $v; return $this; }
    public function getLeadNumber(): ?string { return $this->leadNumber; }
    public function setLeadNumber(?string $v): static { $this->leadNumber = $v; return $this; }
    public function getSalutation(): ?string { return $this->salutation; }
    public function setSalutation(?string $v): static { $this->salutation = $v; return $this; }
    public function getFirstName(): ?string { return $this->firstName; }
    public function setFirstName(?string $v): static { $this->firstName = $v; return $this; }
    public function getLastName(): ?string { return $this->lastName; }
    public function setLastName(?string $v): static { $this->lastName = $v; return $this; }
    public function getCompanyName(): ?string { return $this->companyName; }
    public function setCompanyName(?string $v): static { $this->companyName = $v; return $this; }
    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $v): static { $this->email = $v; return $this; }
    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $v): static { $this->phone = $v; return $this; }
    public function getMobile(): ?string { return $this->mobile; }
    public function setMobile(?string $v): static { $this->mobile = $v; return $this; }
    public function getSource(): ?string { return $this->source; }
    public function setSource(?string $v): static { $this->source = $v; return $this; }
    public function getSourceDetail(): ?string { return $this->sourceDetail; }
    public function setSourceDetail(?string $v): static { $this->sourceDetail = $v; return $this; }
    public function getCampaign(): ?string { return $this->campaign; }
    public function setCampaign(?string $v): static { $this->campaign = $v; return $this; }
    public function getReferrerUrl(): ?string { return $this->referrerUrl; }
    public function setReferrerUrl(?string $v): static { $this->referrerUrl = $v; return $this; }
    public function getSourceModule(): ?LeadSourceModule { return $this->sourceModule; }
    public function setSourceModule(?LeadSourceModule $v): static { $this->sourceModule = $v; return $this; }
    public function getSourceComponent(): ?string { return $this->sourceComponent; }
    public function setSourceComponent(?string $v): static { $this->sourceComponent = $v; return $this; }
    public function getPayload(): ?array { return $this->payload; }
    public function setPayload(?array $v): static { $this->payload = $v; return $this; }
    /** Virtual getter for EasyAdmin TextField — formatValue replaces the actual content */
    public function getPayloadSummary(): string { return ''; }
    public function getUtmSource(): ?string { return $this->utmSource; }
    public function setUtmSource(?string $v): static { $this->utmSource = $v; return $this; }
    public function getUtmMedium(): ?string { return $this->utmMedium; }
    public function setUtmMedium(?string $v): static { $this->utmMedium = $v; return $this; }
    public function getUtmCampaign(): ?string { return $this->utmCampaign; }
    public function setUtmCampaign(?string $v): static { $this->utmCampaign = $v; return $this; }
    public function getUtmTerm(): ?string { return $this->utmTerm; }
    public function setUtmTerm(?string $v): static { $this->utmTerm = $v; return $this; }
    public function getUtmContent(): ?string { return $this->utmContent; }
    public function setUtmContent(?string $v): static { $this->utmContent = $v; return $this; }
    public function getIpAddress(): ?string { return $this->ipAddress; }
    public function setIpAddress(?string $v): static { $this->ipAddress = $v; return $this; }
    public function getUserAgent(): ?string { return $this->userAgent; }
    public function setUserAgent(?string $v): static { $this->userAgent = $v; return $this; }
    public function getInternalNotes(): ?string { return $this->internalNotes; }
    public function setInternalNotes(?string $v): static { $this->internalNotes = $v; return $this; }
    public function isPrivacyAccepted(): bool { return $this->privacyAccepted; }
    public function setPrivacyAccepted(bool $v): static { $this->privacyAccepted = $v; return $this; }
    public function getPrivacyAcceptedAt(): ?\DateTimeImmutable { return $this->privacyAcceptedAt; }
    public function setPrivacyAcceptedAt(?\DateTimeImmutable $v): static { $this->privacyAcceptedAt = $v; return $this; }
    public function getPreferredContactMethod(): ?string { return $this->preferredContactMethod; }
    public function setPreferredContactMethod(?string $v): static { $this->preferredContactMethod = $v; return $this; }
    public function getStreet(): ?string { return $this->street; }
    public function setStreet(?string $v): static { $this->street = $v; return $this; }
    public function getHouseNumber(): ?string { return $this->houseNumber; }
    public function setHouseNumber(?string $v): static { $this->houseNumber = $v; return $this; }
    public function getPostalCode(): ?string { return $this->postalCode; }
    public function setPostalCode(?string $v): static { $this->postalCode = $v; return $this; }
    public function getCity(): ?string { return $this->city; }
    public function setCity(?string $v): static { $this->city = $v; return $this; }
    public function getCountry(): string { return $this->country; }
    public function setCountry(string $v): static { $this->country = $v; return $this; }
    public function getVehicleMake(): ?string { return $this->vehicleMake; }
    public function setVehicleMake(?string $v): static { $this->vehicleMake = $v; return $this; }
    public function getVehicleModel(): ?string { return $this->vehicleModel; }
    public function setVehicleModel(?string $v): static { $this->vehicleModel = $v; return $this; }
    public function getVehicleGeneration(): ?string { return $this->vehicleGeneration; }
    public function setVehicleGeneration(?string $v): static { $this->vehicleGeneration = $v; return $this; }
    public function getVehicleEngine(): ?string { return $this->vehicleEngine; }
    public function setVehicleEngine(?string $v): static { $this->vehicleEngine = $v; return $this; }
    public function getVehicleYear(): ?int { return $this->vehicleYear; }
    public function setVehicleYear(?int $v): static { $this->vehicleYear = $v; return $this; }
    public function getVehicleFuelType(): ?string { return $this->vehicleFuelType; }
    public function setVehicleFuelType(?string $v): static { $this->vehicleFuelType = $v; return $this; }
    public function getVehicleGearbox(): ?string { return $this->vehicleGearbox; }
    public function setVehicleGearbox(?string $v): static { $this->vehicleGearbox = $v; return $this; }
    public function getVehicleVin(): ?string { return $this->vehicleVin; }
    public function setVehicleVin(?string $v): static { $this->vehicleVin = $v; return $this; }
    public function getVehicleLicensePlate(): ?string { return $this->vehicleLicensePlate; }
    public function setVehicleLicensePlate(?string $v): static { $this->vehicleLicensePlate = $v; return $this; }
    public function getVehicleMileage(): ?int { return $this->vehicleMileage; }
    public function setVehicleMileage(?int $v): static { $this->vehicleMileage = $v; return $this; }
    public function getStockHp(): ?int { return $this->stockHp; }
    public function setStockHp(?int $v): static { $this->stockHp = $v; return $this; }
    public function getStockNm(): ?int { return $this->stockNm; }
    public function setStockNm(?int $v): static { $this->stockNm = $v; return $this; }
    public function getTunedHp(): ?int { return $this->tunedHp; }
    public function setTunedHp(?int $v): static { $this->tunedHp = $v; return $this; }
    public function getTunedNm(): ?int { return $this->tunedNm; }
    public function setTunedNm(?int $v): static { $this->tunedNm = $v; return $this; }
    public function getApiVehicleId(): ?string { return $this->apiVehicleId; }
    public function setApiVehicleId(?string $v): static { $this->apiVehicleId = $v; return $this; }
    public function getApiRawData(): ?array { return $this->apiRawData; }
    public function setApiRawData(?array $v): static { $this->apiRawData = $v; return $this; }
    public function getRequestedStage(): ?string { return $this->requestedStage; }
    public function setRequestedStage(?string $v): static { $this->requestedStage = $v; return $this; }
    public function getRequestedService(): ?string { return $this->requestedService; }
    public function setRequestedService(?string $v): static { $this->requestedService = $v; return $this; }
    public function getStatus(): LeadStatus { return $this->status; }
    public function setStatus(LeadStatus $v): static { $this->status = $v; return $this; }
    public function getPriority(): string { return $this->priority; }
    public function setPriority(string $v): static { $this->priority = $v; return $this; }
    public function getBudget(): ?string { return $this->budget; }
    public function setBudget(?string $v): static { $this->budget = $v; return $this; }
    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $v): static { $this->notes = $v; return $this; }
    public function getLostReason(): ?string { return $this->lostReason; }
    public function setLostReason(?string $v): static { $this->lostReason = $v; return $this; }
    public function getLastContactAt(): ?\DateTimeImmutable { return $this->lastContactAt; }
    public function setLastContactAt(?\DateTimeImmutable $v): static { $this->lastContactAt = $v; return $this; }
    public function getNextFollowUpAt(): ?\DateTimeImmutable { return $this->nextFollowUpAt; }
    public function setNextFollowUpAt(?\DateTimeImmutable $v): static { $this->nextFollowUpAt = $v; return $this; }
    public function getQualifiedAt(): ?\DateTimeImmutable { return $this->qualifiedAt; }
    public function setQualifiedAt(?\DateTimeImmutable $v): static { $this->qualifiedAt = $v; return $this; }
    public function getConvertedAt(): ?\DateTimeImmutable { return $this->convertedAt; }
    public function setConvertedAt(?\DateTimeImmutable $v): static { $this->convertedAt = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function isConverted(): bool { return $this->status === LeadStatus::Converted; }
    public function getFullName(): string { return trim(($this->firstName ?? '') . ' ' . ($this->lastName ?? '')); }

    public function getDisplayName(): string
    {
        if ($this->companyName !== null && $this->companyName !== '') {
            return $this->companyName;
        }

        $name = $this->getFullName() ?: ($this->email ?? '');
        return $this->leadNumber ? $this->leadNumber . ' · ' . $name : $name;
    }

    public function getVehicleSummary(): string
    {
        return trim(sprintf(
            '%s %s %s',
            $this->vehicleMake ?? '',
            $this->vehicleModel ?? '',
            $this->vehicleEngine ?? ''
        ));
    }

    public function __toString(): string { return $this->getFullName() ?: ($this->email ?? (string) $this->id); }
}

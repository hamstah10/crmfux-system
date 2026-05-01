<?php

namespace App\Entity\CRM;

use App\Entity\Core\Tenant;
use App\Repository\CustomerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: CustomerRepository::class)]
#[ORM\Table(name: 'customers')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['tenant_id'])]
class Customer
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $customerNumber = null;

    #[ORM\Column(length: 20)]
    private string $customerType = 'private';

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $salutation = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $firstName = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $lastName = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $company = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $contactPerson = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $mobile = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $street = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $houseNumber = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $addressLine2 = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $zip = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $city = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $state = null;

    #[ORM\Column(length: 3)]
    private string $country = 'DE';

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $taxNumber = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $vatId = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $preferredContactMethod = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $preferredLocale = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $tags = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $lexofficeCustomerNumber = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(targetEntity: Vehicle::class, mappedBy: 'customer')]
    private Collection $vehicles;

    #[ORM\OneToMany(targetEntity: Lead::class, mappedBy: 'customer')]
    private Collection $leads;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->createdAt = new \DateTimeImmutable();
        $this->vehicles = new ArrayCollection();
        $this->leads = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void { $this->updatedAt = new \DateTimeImmutable(); }

    public function getId(): Uuid { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $v): static { $this->tenant = $v; return $this; }
    public function getCustomerNumber(): ?string { return $this->customerNumber; }
    public function setCustomerNumber(?string $v): static { $this->customerNumber = $v; return $this; }
    public function getCustomerType(): string { return $this->customerType; }
    public function setCustomerType(string $v): static { $this->customerType = $v; return $this; }
    public function getSalutation(): ?string { return $this->salutation; }
    public function setSalutation(?string $v): static { $this->salutation = $v; return $this; }
    public function getFirstName(): ?string { return $this->firstName; }
    public function setFirstName(?string $v): static { $this->firstName = $v; return $this; }
    public function getLastName(): ?string { return $this->lastName; }
    public function setLastName(?string $v): static { $this->lastName = $v; return $this; }
    public function getCompany(): ?string { return $this->company; }
    public function setCompany(?string $v): static { $this->company = $v; return $this; }
    public function getCompanyName(): ?string { return $this->company; }
    public function setCompanyName(?string $v): static { $this->company = $v; return $this; }
    public function getContactPerson(): ?string { return $this->contactPerson; }
    public function setContactPerson(?string $v): static { $this->contactPerson = $v; return $this; }
    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $v): static { $this->email = $v; return $this; }
    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $v): static { $this->phone = $v; return $this; }
    public function getMobile(): ?string { return $this->mobile; }
    public function setMobile(?string $v): static { $this->mobile = $v; return $this; }
    public function getStreet(): ?string { return $this->street; }
    public function setStreet(?string $v): static { $this->street = $v; return $this; }
    public function getHouseNumber(): ?string { return $this->houseNumber; }
    public function setHouseNumber(?string $v): static { $this->houseNumber = $v; return $this; }
    public function getAddressLine2(): ?string { return $this->addressLine2; }
    public function setAddressLine2(?string $v): static { $this->addressLine2 = $v; return $this; }
    public function getZip(): ?string { return $this->zip; }
    public function setZip(?string $v): static { $this->zip = $v; return $this; }
    public function getPostalCode(): ?string { return $this->zip; }
    public function setPostalCode(?string $v): static { $this->zip = $v; return $this; }
    public function getCity(): ?string { return $this->city; }
    public function setCity(?string $v): static { $this->city = $v; return $this; }
    public function getState(): ?string { return $this->state; }
    public function setState(?string $v): static { $this->state = $v; return $this; }
    public function getCountry(): string { return $this->country; }
    public function setCountry(string $v): static
    {
        $value = strtoupper(trim($v));
        $map = [
            'DEUTSCHLAND' => 'DE',
            'GERMANY' => 'DE',
            'ÖSTERREICH' => 'AT',
            'OESTERREICH' => 'AT',
            'AUSTRIA' => 'AT',
            'SCHWEIZ' => 'CH',
            'SWITZERLAND' => 'CH',
        ];
        $value = $map[$value] ?? $value;

        if ($value === '') {
            $value = 'DE';
        }

        if (strlen($value) > 3) {
            $value = substr($value, 0, 3);
        }

        $this->country = $value;
        return $this;
    }
    public function getTaxNumber(): ?string { return $this->taxNumber; }
    public function setTaxNumber(?string $v): static { $this->taxNumber = $v; return $this; }
    public function getVatId(): ?string { return $this->vatId; }
    public function setVatId(?string $v): static { $this->vatId = $v; return $this; }
    public function getPreferredContactMethod(): ?string { return $this->preferredContactMethod; }
    public function setPreferredContactMethod(?string $v): static { $this->preferredContactMethod = $v; return $this; }
    public function getPreferredLocale(): ?string { return $this->preferredLocale; }
    public function setPreferredLocale(?string $v): static { $this->preferredLocale = $v; return $this; }
    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $v): static { $this->notes = $v; return $this; }
    public function getTags(): ?array { return $this->tags; }
    public function setTags(?array $v): static { $this->tags = $v; return $this; }
    public function getLexofficeCustomerNumber(): ?string { return $this->lexofficeCustomerNumber; }
    public function setLexofficeCustomerNumber(?string $v): static { $this->lexofficeCustomerNumber = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function getVehicles(): Collection { return $this->vehicles; }
    public function getLeads(): Collection { return $this->leads; }

    public function getFullName(): string
    {
        if ($this->company !== null && $this->company !== '') {
            return $this->company;
        }

        return trim(($this->firstName ?? '') . ' ' . ($this->lastName ?? ''));
    }

    public function getDisplayName(): string
    {
        return $this->getFullName();
    }

    public function getDisplayTitle(): string
    {
        $name = $this->getDisplayName();
        return $this->customerNumber ? $this->customerNumber . ' · ' . $name : $name;
    }

    public function getLexofficeContactId(): ?string
    {
        $tags = $this->getTags();
        if (!is_array($tags)) {
            return null;
        }

        $meta = $tags['_integration'] ?? null;
        if (!is_array($meta)) {
            return null;
        }

        $lexoffice = $meta['lexoffice'] ?? null;
        if (!is_array($lexoffice)) {
            return null;
        }

        $contactId = trim((string)($lexoffice['contactId'] ?? ''));
        return $contactId !== '' ? $contactId : null;
    }

    public function getLexofficeSyncStatusLabel(): string
    {
        return $this->getLexofficeContactId() ? 'Synchronisiert' : 'Nicht synchronisiert';
    }

    public function getFullAddress(): string
    {
        return trim(sprintf(
            '%s %s, %s %s, %s',
            $this->street ?? '',
            $this->houseNumber ?? '',
            $this->zip ?? '',
            $this->city ?? '',
            $this->country ?? ''
        ), ', ');
    }

    public function __toString(): string { return $this->getDisplayTitle(); }
}

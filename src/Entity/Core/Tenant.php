<?php

namespace App\Entity\Core;

use App\Repository\TenantRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: TenantRepository::class)]
#[ORM\Table(name: 'tenants')]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['slug'], message: 'Dieser Slug ist bereits vergeben.')]
class Tenant
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    // --- Allgemein ---
    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\Column(length: 100, unique: true)]
    private string $slug = '';

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $companyName = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $legalName = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $tradeName = null;

    // --- Ansprechpartner ---
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $contactPersonFirstName = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $contactPersonLastName = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $contactPersonPosition = null;

    // --- Kontakt ---
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $mobile = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $website = null;

    // --- Adresse ---
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $street = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $houseNumber = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $addressLine2 = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $postalCode = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $city = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $state = null;

    #[ORM\Column(length: 3)]
    private string $country = 'DE';

    // --- Steuerdaten ---
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $taxNumber = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $vatId = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $commercialRegister = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $commercialRegisterNumber = null;

    #[ORM\Column(type: 'boolean')]
    private bool $isVatEnabled = true;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
    private string $defaultVatRate = '19.00';

    // --- Sprache / Währung / Zeit ---
    #[ORM\Column(length: 5)]
    private string $defaultCurrency = 'EUR';

    #[ORM\Column(length: 10)]
    private string $defaultLocale = 'de_DE';

    #[ORM\Column(type: 'json')]
    private array $enabledLocales = ['de', 'en'];

    #[ORM\Column(length: 10)]
    private string $fallbackLocale = 'de';

    #[ORM\Column(length: 60)]
    private string $timezone = 'Europe/Berlin';

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $taxProfile = null;

    // --- E-Mail-Adressen ---
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $invoiceEmail = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $supportEmail = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $notificationEmail = null;

    // --- Branding ---
    #[ORM\Column(length: 500, nullable: true)]
    private ?string $logoPath = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $primaryColor = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $secondaryColor = null;

    // --- Bankdaten ---
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $bankName = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $iban = null;

    #[ORM\Column(length: 15, nullable: true)]
    private ?string $bic = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $accountHolder = null;

    // --- Rechnungsstandard ---
    #[ORM\Column(length: 20)]
    private string $invoicePrefix = 'RE';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $invoiceFooterText = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $invoicePaymentTerms = null;

    #[ORM\Column(type: 'integer')]
    private int $defaultPaymentDueDays = 7;

    // --- System ---
    #[ORM\Column(type: 'boolean')]
    private bool $isActive = true;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(targetEntity: User::class, mappedBy: 'tenant')]
    private Collection $users;

    #[ORM\OneToMany(targetEntity: TenantModule::class, mappedBy: 'tenant', cascade: ['persist', 'remove'])]
    private Collection $tenantModules;

    #[ORM\OneToMany(targetEntity: TenantSubscription::class, mappedBy: 'tenant', cascade: ['persist', 'remove'])]
    private Collection $subscriptions;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->createdAt = new \DateTimeImmutable();
        $this->users = new ArrayCollection();
        $this->tenantModules = new ArrayCollection();
        $this->subscriptions = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void { $this->updatedAt = new \DateTimeImmutable(); }

    public function getId(): Uuid { return $this->id; }
    public function getName(): string { return $this->name; }
    public function setName(string $v): static { $this->name = $v; return $this; }
    public function getSlug(): string { return $this->slug; }
    public function setSlug(string $v): static { $this->slug = $v; return $this; }
    public function getCompanyName(): ?string { return $this->companyName; }
    public function setCompanyName(?string $v): static { $this->companyName = $v; return $this; }
    public function getLegalName(): ?string { return $this->legalName; }
    public function setLegalName(?string $v): static { $this->legalName = $v; return $this; }
    public function getTradeName(): ?string { return $this->tradeName; }
    public function setTradeName(?string $v): static { $this->tradeName = $v; return $this; }
    public function getContactPersonFirstName(): ?string { return $this->contactPersonFirstName; }
    public function setContactPersonFirstName(?string $v): static { $this->contactPersonFirstName = $v; return $this; }
    public function getContactPersonLastName(): ?string { return $this->contactPersonLastName; }
    public function setContactPersonLastName(?string $v): static { $this->contactPersonLastName = $v; return $this; }
    public function getContactPersonPosition(): ?string { return $this->contactPersonPosition; }
    public function setContactPersonPosition(?string $v): static { $this->contactPersonPosition = $v; return $this; }
    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $v): static { $this->email = $v; return $this; }
    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $v): static { $this->phone = $v; return $this; }
    public function getMobile(): ?string { return $this->mobile; }
    public function setMobile(?string $v): static { $this->mobile = $v; return $this; }
    public function getWebsite(): ?string { return $this->website; }
    public function setWebsite(?string $v): static { $this->website = $v; return $this; }
    public function getStreet(): ?string { return $this->street; }
    public function setStreet(?string $v): static { $this->street = $v; return $this; }
    public function getHouseNumber(): ?string { return $this->houseNumber; }
    public function setHouseNumber(?string $v): static { $this->houseNumber = $v; return $this; }
    public function getAddressLine2(): ?string { return $this->addressLine2; }
    public function setAddressLine2(?string $v): static { $this->addressLine2 = $v; return $this; }
    public function getPostalCode(): ?string { return $this->postalCode; }
    public function setPostalCode(?string $v): static { $this->postalCode = $v; return $this; }
    public function getCity(): ?string { return $this->city; }
    public function setCity(?string $v): static { $this->city = $v; return $this; }
    public function getState(): ?string { return $this->state; }
    public function setState(?string $v): static { $this->state = $v; return $this; }
    public function getCountry(): string { return $this->country; }
    public function setCountry(string $v): static { $this->country = $v; return $this; }
    public function getTaxNumber(): ?string { return $this->taxNumber; }
    public function setTaxNumber(?string $v): static { $this->taxNumber = $v; return $this; }
    public function getVatId(): ?string { return $this->vatId; }
    public function setVatId(?string $v): static { $this->vatId = $v; return $this; }
    public function getCommercialRegister(): ?string { return $this->commercialRegister; }
    public function setCommercialRegister(?string $v): static { $this->commercialRegister = $v; return $this; }
    public function getCommercialRegisterNumber(): ?string { return $this->commercialRegisterNumber; }
    public function setCommercialRegisterNumber(?string $v): static { $this->commercialRegisterNumber = $v; return $this; }
    public function isVatEnabled(): bool { return $this->isVatEnabled; }
    public function setIsVatEnabled(bool $v): static { $this->isVatEnabled = $v; return $this; }
    public function getDefaultVatRate(): string { return $this->defaultVatRate; }
    public function setDefaultVatRate(string $v): static { $this->defaultVatRate = $v; return $this; }
    public function getDefaultCurrency(): string { return $this->defaultCurrency; }
    public function setDefaultCurrency(string $v): static { $this->defaultCurrency = $v; return $this; }
    public function getDefaultLocale(): string { return $this->defaultLocale; }
    public function setDefaultLocale(string $v): static { $this->defaultLocale = $v; return $this; }
    public function getEnabledLocales(): array { return $this->enabledLocales; }
    public function setEnabledLocales(array $v): static { $this->enabledLocales = array_values(array_unique(array_filter(array_map('strval', $v)))); return $this; }
    public function getFallbackLocale(): string { return $this->fallbackLocale; }
    public function setFallbackLocale(string $v): static { $this->fallbackLocale = $v; return $this; }
    public function getTimezone(): string { return $this->timezone; }
    public function setTimezone(string $v): static { $this->timezone = $v; return $this; }
    public function getTaxProfile(): ?string { return $this->taxProfile; }
    public function setTaxProfile(?string $v): static { $this->taxProfile = $v; return $this; }
    public function getInvoiceEmail(): ?string { return $this->invoiceEmail; }
    public function setInvoiceEmail(?string $v): static { $this->invoiceEmail = $v; return $this; }
    public function getSupportEmail(): ?string { return $this->supportEmail; }
    public function setSupportEmail(?string $v): static { $this->supportEmail = $v; return $this; }
    public function getNotificationEmail(): ?string { return $this->notificationEmail; }
    public function setNotificationEmail(?string $v): static { $this->notificationEmail = $v; return $this; }
    public function getLogoPath(): ?string { return $this->logoPath; }
    public function setLogoPath(?string $v): static { $this->logoPath = $v; return $this; }
    public function getPrimaryColor(): ?string { return $this->primaryColor; }
    public function setPrimaryColor(?string $v): static { $this->primaryColor = $v; return $this; }
    public function getSecondaryColor(): ?string { return $this->secondaryColor; }
    public function setSecondaryColor(?string $v): static { $this->secondaryColor = $v; return $this; }
    public function getBankName(): ?string { return $this->bankName; }
    public function setBankName(?string $v): static { $this->bankName = $v; return $this; }
    public function getIban(): ?string { return $this->iban; }
    public function setIban(?string $v): static { $this->iban = $v; return $this; }
    public function getBic(): ?string { return $this->bic; }
    public function setBic(?string $v): static { $this->bic = $v; return $this; }
    public function getAccountHolder(): ?string { return $this->accountHolder; }
    public function setAccountHolder(?string $v): static { $this->accountHolder = $v; return $this; }
    public function getInvoicePrefix(): string { return $this->invoicePrefix; }
    public function setInvoicePrefix(string $v): static { $this->invoicePrefix = $v; return $this; }
    public function getInvoiceFooterText(): ?string { return $this->invoiceFooterText; }
    public function setInvoiceFooterText(?string $v): static { $this->invoiceFooterText = $v; return $this; }
    public function getInvoicePaymentTerms(): ?string { return $this->invoicePaymentTerms; }
    public function setInvoicePaymentTerms(?string $v): static { $this->invoicePaymentTerms = $v; return $this; }
    public function getDefaultPaymentDueDays(): int { return $this->defaultPaymentDueDays; }
    public function setDefaultPaymentDueDays(int $v): static { $this->defaultPaymentDueDays = $v; return $this; }
    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $v): static { $this->isActive = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function getUsers(): Collection { return $this->users; }
    public function getTenantModules(): Collection { return $this->tenantModules; }
    public function getSubscriptions(): Collection { return $this->subscriptions; }

    public function getFullAddress(): string
    {
        $parts = array_filter([
            trim(($this->street ?? '') . ' ' . ($this->houseNumber ?? '')),
            $this->addressLine2,
            trim(($this->postalCode ?? '') . ' ' . ($this->city ?? '')),
            $this->country !== 'DE' ? $this->country : null,
        ]);
        return implode(', ', $parts);
    }

    public function __toString(): string { return $this->name; }
}

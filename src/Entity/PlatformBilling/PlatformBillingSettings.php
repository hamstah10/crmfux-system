<?php

namespace App\Entity\PlatformBilling;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'platform_billing_settings')]
#[ORM\HasLifecycleCallbacks]
class PlatformBillingSettings
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private string $companyName = '';

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $legalName = null;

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

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $website = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $taxNumber = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $vatId = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $commercialRegister = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $commercialRegisterNumber = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $bankName = null;

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $iban = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $bic = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $accountHolder = null;

    #[ORM\Column(length: 20)]
    private string $invoicePrefix = 'TF';

    #[ORM\Column(type: 'integer')]
    private int $defaultPaymentDueDays = 7;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $invoiceFooterText = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $invoicePaymentTerms = null;

    #[ORM\Column(type: 'boolean')]
    private bool $isVatEnabled = true;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
    private string $defaultVatRate = '19.00';

    #[ORM\Column(length: 3)]
    private string $defaultCurrency = 'EUR';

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
    public function getCompanyName(): string { return $this->companyName; }
    public function setCompanyName(string $companyName): static { $this->companyName = $companyName; return $this; }
    public function getLegalName(): ?string { return $this->legalName; }
    public function setLegalName(?string $legalName): static { $this->legalName = $legalName; return $this; }
    public function getStreet(): ?string { return $this->street; }
    public function setStreet(?string $street): static { $this->street = $street; return $this; }
    public function getHouseNumber(): ?string { return $this->houseNumber; }
    public function setHouseNumber(?string $houseNumber): static { $this->houseNumber = $houseNumber; return $this; }
    public function getPostalCode(): ?string { return $this->postalCode; }
    public function setPostalCode(?string $postalCode): static { $this->postalCode = $postalCode; return $this; }
    public function getCity(): ?string { return $this->city; }
    public function setCity(?string $city): static { $this->city = $city; return $this; }
    public function getCountry(): string { return $this->country; }
    public function setCountry(string $country): static { $this->country = $country; return $this; }
    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): static { $this->email = $email; return $this; }
    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): static { $this->phone = $phone; return $this; }
    public function getWebsite(): ?string { return $this->website; }
    public function setWebsite(?string $website): static { $this->website = $website; return $this; }
    public function getTaxNumber(): ?string { return $this->taxNumber; }
    public function setTaxNumber(?string $taxNumber): static { $this->taxNumber = $taxNumber; return $this; }
    public function getVatId(): ?string { return $this->vatId; }
    public function setVatId(?string $vatId): static { $this->vatId = $vatId; return $this; }
    public function getCommercialRegister(): ?string { return $this->commercialRegister; }
    public function setCommercialRegister(?string $commercialRegister): static { $this->commercialRegister = $commercialRegister; return $this; }
    public function getCommercialRegisterNumber(): ?string { return $this->commercialRegisterNumber; }
    public function setCommercialRegisterNumber(?string $commercialRegisterNumber): static { $this->commercialRegisterNumber = $commercialRegisterNumber; return $this; }
    public function getBankName(): ?string { return $this->bankName; }
    public function setBankName(?string $bankName): static { $this->bankName = $bankName; return $this; }
    public function getIban(): ?string { return $this->iban; }
    public function setIban(?string $iban): static { $this->iban = $iban; return $this; }
    public function getBic(): ?string { return $this->bic; }
    public function setBic(?string $bic): static { $this->bic = $bic; return $this; }
    public function getAccountHolder(): ?string { return $this->accountHolder; }
    public function setAccountHolder(?string $accountHolder): static { $this->accountHolder = $accountHolder; return $this; }
    public function getInvoicePrefix(): string { return $this->invoicePrefix; }
    public function setInvoicePrefix(string $invoicePrefix): static { $this->invoicePrefix = $invoicePrefix; return $this; }
    public function getDefaultPaymentDueDays(): int { return $this->defaultPaymentDueDays; }
    public function setDefaultPaymentDueDays(int $defaultPaymentDueDays): static { $this->defaultPaymentDueDays = $defaultPaymentDueDays; return $this; }
    public function getInvoiceFooterText(): ?string { return $this->invoiceFooterText; }
    public function setInvoiceFooterText(?string $invoiceFooterText): static { $this->invoiceFooterText = $invoiceFooterText; return $this; }
    public function getInvoicePaymentTerms(): ?string { return $this->invoicePaymentTerms; }
    public function setInvoicePaymentTerms(?string $invoicePaymentTerms): static { $this->invoicePaymentTerms = $invoicePaymentTerms; return $this; }
    public function isVatEnabled(): bool { return $this->isVatEnabled; }
    public function setIsVatEnabled(bool $isVatEnabled): static { $this->isVatEnabled = $isVatEnabled; return $this; }
    public function getDefaultVatRate(): string { return $this->defaultVatRate; }
    public function setDefaultVatRate(string $defaultVatRate): static { $this->defaultVatRate = $defaultVatRate; return $this; }
    public function getDefaultCurrency(): string { return $this->defaultCurrency; }
    public function setDefaultCurrency(string $defaultCurrency): static { $this->defaultCurrency = $defaultCurrency; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function __toString(): string
    {
        return $this->companyName !== '' ? $this->companyName : 'Platform Billing Settings';
    }
}

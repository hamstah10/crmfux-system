<?php

namespace App\Entity\Widget;

use App\Entity\Core\Tenant;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'widget_configs')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['tenant_id'])]
class WidgetConfig
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive = true;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private string $title = 'Chiptuning Konfigurator';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $subtitle = null;

    #[ORM\Column(length: 100)]
    private string $buttonText = 'Anfrage senden';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $successTitle = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $successMessage = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $primaryColor = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $secondaryColor = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $backgroundColor = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $textColor = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $logoPath = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $customCss = null;

    #[ORM\Column(length: 30)]
    private string $layoutVariant = 'default';

    #[ORM\Column(length: 30)]
    private string $templateVariant = 'performance';

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $allowedDomains = null;

    #[ORM\Column(type: 'boolean')]
    private bool $collectPhone = true;

    #[ORM\Column(type: 'boolean')]
    private bool $collectEmail = true;

    #[ORM\Column(type: 'boolean')]
    private bool $collectVin = false;

    #[ORM\Column(type: 'boolean')]
    private bool $collectLicensePlate = false;

    #[ORM\Column(type: 'boolean')]
    private bool $collectMileage = false;

    #[ORM\Column(type: 'boolean')]
    private bool $requirePhone = true;

    #[ORM\Column(type: 'boolean')]
    private bool $requireEmail = false;

    #[ORM\Column(type: 'boolean')]
    private bool $requirePrivacyConsent = true;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $privacyText = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $privacyUrl = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $redirectUrl = null;

    #[ORM\Column(type: 'boolean')]
    private bool $trackingEnabled = true;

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

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $isActive): static { $this->isActive = $isActive; return $this; }

    public function getName(): ?string { return $this->name; }
    public function setName(?string $name): static { $this->name = $name; return $this; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): static { $this->title = $title; return $this; }

    public function getSubtitle(): ?string { return $this->subtitle; }
    public function setSubtitle(?string $subtitle): static { $this->subtitle = $subtitle; return $this; }

    public function getButtonText(): string { return $this->buttonText; }
    public function setButtonText(string $buttonText): static { $this->buttonText = $buttonText; return $this; }

    public function getSuccessTitle(): ?string { return $this->successTitle; }
    public function setSuccessTitle(?string $successTitle): static { $this->successTitle = $successTitle; return $this; }

    public function getSuccessMessage(): ?string { return $this->successMessage; }
    public function setSuccessMessage(?string $successMessage): static { $this->successMessage = $successMessage; return $this; }

    public function getPrimaryColor(): ?string { return $this->primaryColor; }
    public function setPrimaryColor(?string $primaryColor): static { $this->primaryColor = $primaryColor; return $this; }

    public function getSecondaryColor(): ?string { return $this->secondaryColor; }
    public function setSecondaryColor(?string $secondaryColor): static { $this->secondaryColor = $secondaryColor; return $this; }

    public function getBackgroundColor(): ?string { return $this->backgroundColor; }
    public function setBackgroundColor(?string $backgroundColor): static { $this->backgroundColor = $backgroundColor; return $this; }

    public function getTextColor(): ?string { return $this->textColor; }
    public function setTextColor(?string $textColor): static { $this->textColor = $textColor; return $this; }

    public function getLogoPath(): ?string { return $this->logoPath; }
    public function setLogoPath(?string $logoPath): static { $this->logoPath = $logoPath; return $this; }

    public function getCustomCss(): ?string { return $this->customCss; }
    public function setCustomCss(?string $customCss): static { $this->customCss = $customCss; return $this; }

    public function getLayoutVariant(): string { return $this->layoutVariant; }
    public function setLayoutVariant(string $layoutVariant): static { $this->layoutVariant = $layoutVariant; return $this; }

    public function getTemplateVariant(): string { return $this->templateVariant; }
    public function setTemplateVariant(string $templateVariant): static { $this->templateVariant = $templateVariant; return $this; }

    public function getAllowedDomains(): ?array { return $this->allowedDomains; }
    public function setAllowedDomains(?array $allowedDomains): static { $this->allowedDomains = $allowedDomains; return $this; }

    public function isCollectPhone(): bool { return $this->collectPhone; }
    public function setCollectPhone(bool $collectPhone): static { $this->collectPhone = $collectPhone; return $this; }

    public function isCollectEmail(): bool { return $this->collectEmail; }
    public function setCollectEmail(bool $collectEmail): static { $this->collectEmail = $collectEmail; return $this; }

    public function isCollectVin(): bool { return $this->collectVin; }
    public function setCollectVin(bool $collectVin): static { $this->collectVin = $collectVin; return $this; }

    public function isCollectLicensePlate(): bool { return $this->collectLicensePlate; }
    public function setCollectLicensePlate(bool $collectLicensePlate): static { $this->collectLicensePlate = $collectLicensePlate; return $this; }

    public function isCollectMileage(): bool { return $this->collectMileage; }
    public function setCollectMileage(bool $collectMileage): static { $this->collectMileage = $collectMileage; return $this; }

    public function isRequirePhone(): bool { return $this->requirePhone; }
    public function setRequirePhone(bool $requirePhone): static { $this->requirePhone = $requirePhone; return $this; }

    public function isRequireEmail(): bool { return $this->requireEmail; }
    public function setRequireEmail(bool $requireEmail): static { $this->requireEmail = $requireEmail; return $this; }

    public function isRequirePrivacyConsent(): bool { return $this->requirePrivacyConsent; }
    public function setRequirePrivacyConsent(bool $requirePrivacyConsent): static { $this->requirePrivacyConsent = $requirePrivacyConsent; return $this; }

    public function getPrivacyText(): ?string { return $this->privacyText; }
    public function setPrivacyText(?string $privacyText): static { $this->privacyText = $privacyText; return $this; }

    public function getPrivacyUrl(): ?string { return $this->privacyUrl; }
    public function setPrivacyUrl(?string $privacyUrl): static { $this->privacyUrl = $privacyUrl; return $this; }

    public function getRedirectUrl(): ?string { return $this->redirectUrl; }
    public function setRedirectUrl(?string $redirectUrl): static { $this->redirectUrl = $redirectUrl; return $this; }

    public function isTrackingEnabled(): bool { return $this->trackingEnabled; }
    public function setTrackingEnabled(bool $trackingEnabled): static { $this->trackingEnabled = $trackingEnabled; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function __toString(): string
    {
        return $this->name ?? $this->title;
    }
}

<?php

namespace App\Entity\Catalog;

use App\Entity\Core\Tenant;
use App\Entity\Core\User;
use App\Repository\Catalog\CatalogItemRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CatalogItemRepository::class)]
#[ORM\Table(name: 'catalog_items')]
#[ORM\HasLifecycleCallbacks]
#[ORM\UniqueConstraint(name: 'uniq_catalog_item_tenant_slug', columns: ['tenant_id', 'slug'])]
#[ORM\Index(columns: ['tenant_id', 'status'])]
#[ORM\Index(columns: ['tenant_id', 'type'])]
class CatalogItem
{
    public const TYPE_PRODUCT = 'product';
    public const TYPE_SERVICE = 'service';
    public const TYPE_PACKAGE = 'package';
    public const TYPE_ADDON = 'addon';
    public const TYPE_VOUCHER = 'voucher';
    public const TYPE_FEE = 'fee';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_ARCHIVED = 'archived';

    public const VISIBILITY_INTERNAL = 'internal';
    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_WIDGET = 'widget';
    public const VISIBILITY_HIDDEN = 'hidden';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\Column(length: 30)]
    private string $itemNumber = '';

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $sku = null;

    #[ORM\Column(length: 30)]
    private string $type = self::TYPE_SERVICE;

    #[ORM\Column(length: 255)]
    private string $name = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $slug = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $shortDescription = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\ManyToOne(targetEntity: CatalogCategory::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?CatalogCategory $category = null;

    #[ORM\ManyToMany(targetEntity: CatalogTag::class, inversedBy: 'items')]
    #[ORM\JoinTable(name: 'catalog_item_tags')]
    private Collection $tags;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $tagsJson = null;

    #[ORM\Column(length: 30)]
    private string $status = self::STATUS_DRAFT;

    #[ORM\Column(length: 30)]
    private string $visibility = self::VISIBILITY_INTERNAL;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $purchasePriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $regularPriceNet = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $salePriceNet = null;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
    private string $taxRate = '19.00';

    #[ORM\Column(length: 5)]
    private string $currency = 'EUR';

    #[ORM\Column(length: 30)]
    private string $unit = 'piece';

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $durationMinutes = null;

    #[ORM\Column(type: 'boolean')]
    private bool $isFeatured = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isBookable = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isRecurring = false;

    #[ORM\Column(type: 'boolean')]
    private bool $isDigital = false;

    #[ORM\Column(type: 'boolean')]
    private bool $requiresVehicle = true;

    #[ORM\Column(type: 'boolean')]
    private bool $requiresAppointment = false;

    #[ORM\Column(type: 'boolean')]
    private bool $stockTrackingEnabled = false;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $stockQuantity = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $lowStockThreshold = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $mainImage = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $gallery = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $videos = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $documents = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $manufacturer = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $brand = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $supplier = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $supplierSku = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $serviceKey = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $stageKey = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $compatibleFuelTypes = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $compatibleVehicleTypes = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $internalNotes = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $customerNotes = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $metaTitle = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $metaDescription = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $createdBy = null;

    #[ORM\OneToMany(targetEntity: CatalogMedia::class, mappedBy: 'catalogItem', cascade: ['remove'])]
    #[ORM\OrderBy(['sortOrder' => 'ASC'])]
    private Collection $media;

    #[ORM\OneToMany(targetEntity: CatalogPriceHistory::class, mappedBy: 'catalogItem', cascade: ['remove'])]
    #[ORM\OrderBy(['changedAt' => 'DESC'])]
    private Collection $priceHistory;

    #[ORM\OneToMany(targetEntity: CatalogBundleItem::class, mappedBy: 'bundle', cascade: ['remove'])]
    #[ORM\OrderBy(['sortOrder' => 'ASC'])]
    private Collection $bundleItems;

    #[ORM\OneToMany(targetEntity: CatalogRelation::class, mappedBy: 'sourceItem', cascade: ['remove'])]
    private Collection $relations;

    #[ORM\OneToMany(targetEntity: CatalogVehicleRule::class, mappedBy: 'catalogItem', cascade: ['remove'])]
    private Collection $vehicleRules;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $sortOrder = 0;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->tags = new ArrayCollection();
        $this->media = new ArrayCollection();
        $this->priceHistory = new ArrayCollection();
        $this->bundleItems = new ArrayCollection();
        $this->relations = new ArrayCollection();
        $this->vehicleRules = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        if ($this->tenant instanceof Tenant) {
            if ($this->currency === '') {
                $this->currency = $this->tenant->getDefaultCurrency();
            }
            if ($this->taxRate === '0.00' || $this->taxRate === '') {
                $this->taxRate = $this->tenant->getDefaultVatRate();
            }
        }
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $v): static
    {
        $this->tenant = $v;
        if ($v instanceof Tenant) {
            if ($this->currency === 'EUR' || $this->currency === '') {
                $this->currency = $v->getDefaultCurrency();
            }
            if ($this->taxRate === '19.00' || $this->taxRate === '') {
                $this->taxRate = $v->getDefaultVatRate();
            }
        }
        return $this;
    }

    public function getItemNumber(): string { return $this->itemNumber; }
    public function setItemNumber(string $v): static { $this->itemNumber = $v; return $this; }
    public function getSku(): ?string { return $this->sku; }
    public function setSku(?string $v): static { $this->sku = $v; return $this; }
    public function getType(): string { return $this->type; }
    public function setType(string $v): static { $this->type = $v; return $this; }
    public function getName(): string { return $this->name; }
    public function setName(string $v): static { $this->name = $v; return $this; }
    public function getSlug(): ?string { return $this->slug; }
    public function setSlug(?string $v): static { $this->slug = $v; return $this; }
    public function getShortDescription(): ?string { return $this->shortDescription; }
    public function setShortDescription(?string $v): static { $this->shortDescription = $v; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): static { $this->description = $v; return $this; }
    public function getCategory(): ?CatalogCategory { return $this->category; }
    public function setCategory(?CatalogCategory $v): static { $this->category = $v; return $this; }
    public function getTags(): Collection { return $this->tags; }
    public function addTag(CatalogTag $tag): static { if (!$this->tags->contains($tag)) { $this->tags->add($tag); } return $this; }
    public function removeTag(CatalogTag $tag): static { $this->tags->removeElement($tag); return $this; }
    public function getTagsJson(): ?array { return $this->tagsJson; }
    public function setTagsJson(?array $v): static { $this->tagsJson = $v; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $v): static { $this->status = $v; return $this; }
    public function getVisibility(): string { return $this->visibility; }
    public function setVisibility(string $v): static { $this->visibility = $v; return $this; }
    public function getPurchasePriceNet(): ?string { return $this->purchasePriceNet; }
    public function setPurchasePriceNet(?string $v): static { $this->purchasePriceNet = $v; return $this; }
    public function getRegularPriceNet(): string { return $this->regularPriceNet; }
    public function setRegularPriceNet(string $v): static { $this->regularPriceNet = $v; return $this; }
    public function getSalePriceNet(): ?string { return $this->salePriceNet; }
    public function setSalePriceNet(?string $v): static { $this->salePriceNet = $v; return $this; }
    public function getTaxRate(): string { return $this->taxRate; }
    public function setTaxRate(string $v): static { $this->taxRate = $v; return $this; }
    public function getCurrency(): string { return $this->currency; }
    public function setCurrency(string $v): static { $this->currency = $v; return $this; }
    public function getUnit(): string { return $this->unit; }
    public function setUnit(string $v): static { $this->unit = $v; return $this; }
    public function getDurationMinutes(): ?int { return $this->durationMinutes; }
    public function setDurationMinutes(?int $v): static { $this->durationMinutes = $v; return $this; }
    public function getEstimatedDurationMinutes(): ?int { return $this->durationMinutes; }
    public function setEstimatedDurationMinutes(?int $v): static { $this->durationMinutes = $v; return $this; }
    public function isFeatured(): bool { return $this->isFeatured; }
    public function setIsFeatured(bool $v): static { $this->isFeatured = $v; return $this; }
    public function isBookable(): bool { return $this->isBookable; }
    public function setIsBookable(bool $v): static { $this->isBookable = $v; return $this; }
    public function isRecurring(): bool { return $this->isRecurring; }
    public function setIsRecurring(bool $v): static { $this->isRecurring = $v; return $this; }
    public function isDigital(): bool { return $this->isDigital; }
    public function setIsDigital(bool $v): static { $this->isDigital = $v; return $this; }
    public function isRequiresVehicle(): bool { return $this->requiresVehicle; }
    public function setRequiresVehicle(bool $v): static { $this->requiresVehicle = $v; return $this; }
    public function isRequiresAppointment(): bool { return $this->requiresAppointment; }
    public function setRequiresAppointment(bool $v): static { $this->requiresAppointment = $v; return $this; }
    public function isStockTrackingEnabled(): bool { return $this->stockTrackingEnabled; }
    public function setStockTrackingEnabled(bool $v): static { $this->stockTrackingEnabled = $v; return $this; }
    public function getStockQuantity(): ?int { return $this->stockQuantity; }
    public function setStockQuantity(?int $v): static { $this->stockQuantity = $v; return $this; }
    public function getLowStockThreshold(): ?int { return $this->lowStockThreshold; }
    public function setLowStockThreshold(?int $v): static { $this->lowStockThreshold = $v; return $this; }
    public function getMainImage(): ?string { return $this->mainImage; }
    public function setMainImage(?string $v): static { $this->mainImage = $v; return $this; }
    public function getGallery(): ?array { return $this->gallery; }
    public function setGallery(?array $v): static { $this->gallery = $v; return $this; }
    public function getVideos(): ?array { return $this->videos; }
    public function setVideos(?array $v): static { $this->videos = $v; return $this; }
    public function getDocuments(): ?array { return $this->documents; }
    public function setDocuments(?array $v): static { $this->documents = $v; return $this; }
    public function getManufacturer(): ?string { return $this->manufacturer; }
    public function setManufacturer(?string $v): static { $this->manufacturer = $v; return $this; }
    public function getBrand(): ?string { return $this->brand; }
    public function setBrand(?string $v): static { $this->brand = $v; return $this; }
    public function getSupplier(): ?string { return $this->supplier; }
    public function setSupplier(?string $v): static { $this->supplier = $v; return $this; }
    public function getSupplierSku(): ?string { return $this->supplierSku; }
    public function setSupplierSku(?string $v): static { $this->supplierSku = $v; return $this; }
    public function getServiceKey(): ?string { return $this->serviceKey; }
    public function setServiceKey(?string $v): static { $this->serviceKey = $v; return $this; }
    public function getStageKey(): ?string { return $this->stageKey; }
    public function setStageKey(?string $v): static { $this->stageKey = $v; return $this; }
    public function getCompatibleFuelTypes(): ?array { return $this->compatibleFuelTypes; }
    public function setCompatibleFuelTypes(?array $v): static { $this->compatibleFuelTypes = $v; return $this; }
    public function getCompatibleVehicleTypes(): ?array { return $this->compatibleVehicleTypes; }
    public function setCompatibleVehicleTypes(?array $v): static { $this->compatibleVehicleTypes = $v; return $this; }
    public function getInternalNotes(): ?string { return $this->internalNotes; }
    public function setInternalNotes(?string $v): static { $this->internalNotes = $v; return $this; }
    public function getCustomerNotes(): ?string { return $this->customerNotes; }
    public function setCustomerNotes(?string $v): static { $this->customerNotes = $v; return $this; }
    public function getMetaTitle(): ?string { return $this->metaTitle; }
    public function setMetaTitle(?string $v): static { $this->metaTitle = $v; return $this; }
    public function getMetaDescription(): ?string { return $this->metaDescription; }
    public function setMetaDescription(?string $v): static { $this->metaDescription = $v; return $this; }
    public function getCreatedBy(): ?User { return $this->createdBy; }
    public function setCreatedBy(?User $v): static { $this->createdBy = $v; return $this; }
    public function getMedia(): Collection { return $this->media; }
    public function getPriceHistory(): Collection { return $this->priceHistory; }
    public function getBundleItems(): Collection { return $this->bundleItems; }
    public function getRelations(): Collection { return $this->relations; }
    public function getVehicleRules(): Collection { return $this->vehicleRules; }
    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $v): static { $this->sortOrder = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function getActivePriceNet(): string
    {
        if ($this->salePriceNet !== null
            && (float) $this->salePriceNet > 0
            && (float) $this->salePriceNet < (float) $this->regularPriceNet
        ) {
            return $this->salePriceNet;
        }

        return $this->regularPriceNet;
    }

    public function getPriceGross(): float
    {
        return round((float) $this->getActivePriceNet() * (1 + ((float) $this->taxRate / 100)), 2);
    }

    public function getMarginNet(): ?float
    {
        if ($this->purchasePriceNet === null) {
            return null;
        }

        return round((float) $this->getActivePriceNet() - (float) $this->purchasePriceNet, 2);
    }

    public function getMarginPercent(): ?float
    {
        $margin = $this->getMarginNet();
        $activePrice = (float) $this->getActivePriceNet();

        if ($margin === null || $activePrice <= 0) {
            return null;
        }

        return round($margin / $activePrice * 100, 2);
    }

    public function __toString(): string
    {
        return $this->name;
    }
}

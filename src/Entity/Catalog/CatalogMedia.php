<?php

namespace App\Entity\Catalog;

use App\Entity\Core\Tenant;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'catalog_media')]
#[ORM\HasLifecycleCallbacks]
class CatalogMedia
{
    public const TYPE_IMAGE = 'image';
    public const TYPE_VIDEO = 'video';
    public const TYPE_PDF = 'pdf';
    public const TYPE_DOCUMENT = 'document';
    public const TYPE_MANUAL = 'manual';
    public const TYPE_CERTIFICATE = 'certificate';
    public const TYPE_OTHER = 'other';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: CatalogItem::class, inversedBy: 'media')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?CatalogItem $catalogItem = null;

    #[ORM\ManyToOne(targetEntity: CatalogCategory::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?CatalogCategory $category = null;

    #[ORM\Column(length: 30)]
    private string $type = self::TYPE_IMAGE;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $title = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 255)]
    private string $originalFilename = '';

    #[ORM\Column(length: 255)]
    private string $storedFilename = '';

    #[ORM\Column(length: 500)]
    private string $storagePath = '';

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $publicUrl = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $mimeType = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $fileSize = null;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $sortOrder = 0;

    #[ORM\Column(type: 'boolean')]
    private bool $isPrimary = false;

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
    public function getCategory(): ?CatalogCategory { return $this->category; }
    public function setCategory(?CatalogCategory $v): static { $this->category = $v; return $this; }
    public function getType(): string { return $this->type; }
    public function setType(string $v): static { $this->type = $v; return $this; }
    public function getTitle(): ?string { return $this->title; }
    public function setTitle(?string $v): static { $this->title = $v; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): static { $this->description = $v; return $this; }
    public function getOriginalFilename(): string { return $this->originalFilename; }
    public function setOriginalFilename(string $v): static { $this->originalFilename = $v; return $this; }
    public function getStoredFilename(): string { return $this->storedFilename; }
    public function setStoredFilename(string $v): static { $this->storedFilename = $v; return $this; }
    public function getStoragePath(): string { return $this->storagePath; }
    public function setStoragePath(string $v): static { $this->storagePath = $v; return $this; }
    public function getPublicUrl(): ?string { return $this->publicUrl; }
    public function setPublicUrl(?string $v): static { $this->publicUrl = $v; return $this; }
    public function getMimeType(): ?string { return $this->mimeType; }
    public function setMimeType(?string $v): static { $this->mimeType = $v; return $this; }
    public function getFileSize(): ?int { return $this->fileSize; }
    public function setFileSize(?int $v): static { $this->fileSize = $v; return $this; }
    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $v): static { $this->sortOrder = $v; return $this; }
    public function isPrimary(): bool { return $this->isPrimary; }
    public function setIsPrimary(bool $v): static { $this->isPrimary = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    // Legacy compatibility
    public function getFileName(): string { return $this->originalFilename; }
    public function setFileName(string $v): static { $this->originalFilename = $v; return $this; }
    public function getFilePath(): string { return $this->storagePath; }
    public function setFilePath(string $v): static { $this->storagePath = $v; return $this; }
    public function isCover(): bool { return $this->isPrimary; }
    public function setIsCover(bool $v): static { $this->isPrimary = $v; return $this; }
}

<?php

namespace App\Entity\Catalog;

use App\Entity\Core\Tenant;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'catalog_relations')]
#[ORM\HasLifecycleCallbacks]
class CatalogRelation
{
    public const TYPE_UPSELL = 'upsell';
    public const TYPE_CROSS_SELL = 'cross_sell';
    public const TYPE_ALTERNATIVE = 'alternative';
    public const TYPE_REQUIRES = 'requires';
    public const TYPE_INCLUDES = 'includes';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\ManyToOne(targetEntity: CatalogItem::class, inversedBy: 'relations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE', name: 'source_item_id')]
    private ?CatalogItem $sourceItem = null;

    #[ORM\ManyToOne(targetEntity: CatalogItem::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE', name: 'target_item_id')]
    private ?CatalogItem $targetItem = null;

    #[ORM\Column(length: 30)]
    private string $relationType = self::TYPE_UPSELL;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $sortOrder = 0;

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
    public function getSourceItem(): ?CatalogItem { return $this->sourceItem; }
    public function setSourceItem(?CatalogItem $v): static { $this->sourceItem = $v; return $this; }
    public function getTargetItem(): ?CatalogItem { return $this->targetItem; }
    public function setTargetItem(?CatalogItem $v): static { $this->targetItem = $v; return $this; }
    public function getRelationType(): string { return $this->relationType; }
    public function setRelationType(string $v): static { $this->relationType = $v; return $this; }
    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $v): static { $this->sortOrder = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
}

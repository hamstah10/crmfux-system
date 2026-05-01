<?php

namespace App\Entity\Core;

use Knp\DoctrineBehaviors\Contract\Entity\TranslatableInterface;
use Knp\DoctrineBehaviors\Model\Translatable\TranslatableTrait;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'tenant_text_templates')]
#[ORM\UniqueConstraint(columns: ['tenant_id', 'type', 'template_key'])]
#[ORM\Index(columns: ['tenant_id', 'type'])]
#[ORM\HasLifecycleCallbacks]
class TenantTextTemplate implements TranslatableInterface
{
    use TranslatableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\Column(length: 80)]
    private string $type = '';

    #[ORM\Column(name: 'template_key', length: 120)]
    private string $templateKey = '';

    #[ORM\Column(type: 'boolean')]
    private bool $isDefault = false;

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
    public function getType(): string { return $this->type; }
    public function setType(string $v): static { $this->type = $v; return $this; }
    public function getTemplateKey(): string { return $this->templateKey; }
    public function setTemplateKey(string $v): static { $this->templateKey = $v; return $this; }
    public function isDefault(): bool { return $this->isDefault; }
    public function setIsDefault(bool $v): static { $this->isDefault = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function getTitle(): ?string
    {
        /** @var TenantTextTemplateTranslation $translation */
        $translation = $this->translate();
        return $translation->getTitle();
    }

    public function getSubject(): ?string
    {
        /** @var TenantTextTemplateTranslation $translation */
        $translation = $this->translate();
        return $translation->getSubject();
    }

    public function getContent(): ?string
    {
        /** @var TenantTextTemplateTranslation $translation */
        $translation = $this->translate();
        return $translation->getContent();
    }
}

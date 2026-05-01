<?php

namespace App\Entity\Billing;

use App\Entity\Core\Tenant;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'invoice_number_ranges')]
#[ORM\UniqueConstraint(columns: ['tenant_id', 'year'])]
#[ORM\HasLifecycleCallbacks]
class InvoiceNumberRange
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\Column(length: 20)]
    private string $prefix = 'RE';

    #[ORM\Column(type: 'integer')]
    private int $nextNumber = 1;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $suffix = null;

    #[ORM\Column(type: 'integer')]
    private int $year;

    #[ORM\Column(type: 'integer')]
    private int $padding = 4;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive = true;

    #[ORM\Column(type: 'boolean')]
    private bool $resetYearly = true;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $formatPattern = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->year = (int) date('Y');
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void { $this->updatedAt = new \DateTimeImmutable(); }

    public function getId(): ?int { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $t): static { $this->tenant = $t; return $this; }
    public function getPrefix(): string { return $this->prefix; }
    public function setPrefix(string $v): static { $this->prefix = $v; return $this; }
    public function getNextNumber(): int { return $this->nextNumber; }
    public function setNextNumber(int $v): static { $this->nextNumber = $v; return $this; }
    public function getSuffix(): ?string { return $this->suffix; }
    public function setSuffix(?string $v): static { $this->suffix = $v; return $this; }
    public function getYear(): int { return $this->year; }
    public function setYear(int $v): static { $this->year = $v; return $this; }
    public function getPadding(): int { return $this->padding; }
    public function setPadding(int $v): static { $this->padding = $v; return $this; }
    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $v): static { $this->isActive = $v; return $this; }
    public function isResetYearly(): bool { return $this->resetYearly; }
    public function setResetYearly(bool $v): static { $this->resetYearly = $v; return $this; }
    public function getFormatPattern(): ?string { return $this->formatPattern; }
    public function setFormatPattern(?string $v): static { $this->formatPattern = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function formatNumber(int $number): string
    {
        $padded = str_pad((string) $number, $this->padding, '0', STR_PAD_LEFT);
        return $this->prefix . '-' . $this->year . '-' . $padded . ($this->suffix ? '-' . $this->suffix : '');
    }
}

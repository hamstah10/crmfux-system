<?php

namespace App\Entity\Core;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'number_ranges')]
#[ORM\UniqueConstraint(columns: ['tenant_id', 'prefix', 'year'])]
class NumberRange
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\Column(length: 20)]
    private string $prefix = '';

    #[ORM\Column(type: 'integer')]
    private int $year;

    #[ORM\Column(type: 'integer')]
    private int $nextNumber = 1;

    #[ORM\Column(type: 'integer')]
    private int $padding = 4;

    public function __construct()
    {
        $this->year = (int) date('Y');
    }

    public function getId(): ?int { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $v): static { $this->tenant = $v; return $this; }
    public function getPrefix(): string { return $this->prefix; }
    public function setPrefix(string $v): static { $this->prefix = $v; return $this; }
    public function getYear(): int { return $this->year; }
    public function setYear(int $v): static { $this->year = $v; return $this; }
    public function getNextNumber(): int { return $this->nextNumber; }
    public function setNextNumber(int $v): static { $this->nextNumber = $v; return $this; }
    public function getPadding(): int { return $this->padding; }
    public function setPadding(int $v): static { $this->padding = $v; return $this; }

    public function formatNumber(int $number): string
    {
        return $this->prefix . '-' . $this->year . '-' . str_pad((string) $number, $this->padding, '0', STR_PAD_LEFT);
    }
}

<?php

namespace App\Entity\Analytics;

use App\Entity\Core\Tenant;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'analytics_snapshots')]
#[ORM\Index(columns: ['tenant_id', 'scope', 'metric_key', 'period_start'], name: 'idx_snapshot_lookup')]
class AnalyticsSnapshot
{
    const SCOPE_TENANT   = 'tenant';
    const SCOPE_PLATFORM = 'platform';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Tenant $tenant = null;

    #[ORM\Column(length: 20)]
    private string $scope = self::SCOPE_TENANT;

    #[ORM\Column(length: 100)]
    private string $metricKey = '';

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $periodStart;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $periodEnd;

    #[ORM\Column(type: 'json')]
    private array $valueJson = [];

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getTenant(): ?Tenant { return $this->tenant; }
    public function setTenant(?Tenant $t): static { $this->tenant = $t; return $this; }
    public function getScope(): string { return $this->scope; }
    public function setScope(string $s): static { $this->scope = $s; return $this; }
    public function getMetricKey(): string { return $this->metricKey; }
    public function setMetricKey(string $k): static { $this->metricKey = $k; return $this; }
    public function getPeriodStart(): \DateTimeImmutable { return $this->periodStart; }
    public function setPeriodStart(\DateTimeImmutable $d): static { $this->periodStart = $d; return $this; }
    public function getPeriodEnd(): \DateTimeImmutable { return $this->periodEnd; }
    public function setPeriodEnd(\DateTimeImmutable $d): static { $this->periodEnd = $d; return $this; }
    public function getValueJson(): array { return $this->valueJson; }
    public function setValueJson(array $v): static { $this->valueJson = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}

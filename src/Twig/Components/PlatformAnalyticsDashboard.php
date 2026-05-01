<?php

namespace App\Twig\Components;

use App\Dto\Analytics\DateRangeDto;
use App\Service\Analytics\Chart\PlatformChartBuilder;
use App\Service\Analytics\PlatformAnalyticsService;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('PlatformAnalyticsDashboard', template: 'components/PlatformAnalyticsDashboard.html.twig')]
class PlatformAnalyticsDashboard
{
    use DefaultActionTrait;

    #[LiveProp(writable: true)]
    public string $range = 'this_month';

    public function __construct(
        private readonly PlatformAnalyticsService $service,
        private readonly PlatformChartBuilder $chartBuilder,
    ) {}

    private function getRange(): DateRangeDto
    {
        return DateRangeDto::preset($this->range);
    }

    public function getOverview(): array
    {
        return $this->service->getOverview($this->getRange()->from, $this->getRange()->to);
    }

    public function getRevenueStats(): array
    {
        return $this->service->getRevenueStats($this->getRange()->from, $this->getRange()->to);
    }

    public function getModuleStats(): array
    {
        return $this->service->getModuleStats();
    }

    public function getUsageStats(): array
    {
        return $this->service->getUsageStats($this->getRange()->from, $this->getRange()->to);
    }

    public function getApiStats(): array
    {
        return $this->service->getApiStats();
    }

    public function getModuleChart()
    {
        return $this->chartBuilder->buildModuleDistribution();
    }

    public function getRevenueChart()
    {
        return $this->chartBuilder->buildRevenueOverTime($this->getRange()->from, $this->getRange()->to);
    }

    #[LiveAction]
    public function changeRange(#[LiveArg] string $range): void
    {
        $this->range = $range;
    }
}

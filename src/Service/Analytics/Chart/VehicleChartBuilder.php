<?php

namespace App\Service\Analytics\Chart;

use App\Dto\Analytics\DateRangeDto;
use App\Entity\Core\Tenant;
use App\Service\Analytics\Query\VehicleAnalyticsQuery;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;

class VehicleChartBuilder
{
    public function __construct(
        private readonly ChartBuilderInterface $chartBuilder,
        private readonly VehicleAnalyticsQuery $query,
    ) {}

    public function buildTopMakes(Tenant $tenant, DateRangeDto $range): Chart
    {
        $stats = $this->query->getStats($tenant, $range->from, $range->to);
        $rows  = array_slice($stats['topMakes'], 0, 8);

        $chart = $this->chartBuilder->createChart(Chart::TYPE_BAR);
        $chart->setData([
            'labels'   => array_column($rows, 'make'),
            'datasets' => [[
                'label'           => 'Fahrzeuge',
                'data'            => array_map(fn($r) => (int) $r['cnt'], $rows),
                'backgroundColor' => '#6f42c1',
                'borderRadius'    => 4,
            ]],
        ]);
        $chart->setOptions(['responsive' => true, 'indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]]]);
        return $chart;
    }

    public function buildTopStages(Tenant $tenant, DateRangeDto $range): Chart
    {
        $stats = $this->query->getStats($tenant, $range->from, $range->to);
        $rows  = array_slice($stats['topStages'], 0, 8);

        $chart = $this->chartBuilder->createChart(Chart::TYPE_DOUGHNUT);
        $chart->setData([
            'labels'   => array_column($rows, 'stageName'),
            'datasets' => [[
                'data'            => array_map(fn($r) => (int) $r['cnt'], $rows),
                'backgroundColor' => ['#e8472a','#ff6b35','#ffa500','#ffd700','#9dc183','#4caf50','#2196f3','#673ab7'],
            ]],
        ]);
        $chart->setOptions(['responsive' => true]);
        return $chart;
    }
}

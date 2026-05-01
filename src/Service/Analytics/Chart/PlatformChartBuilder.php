<?php

namespace App\Service\Analytics\Chart;

use App\Service\Analytics\PlatformAnalyticsService;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;

class PlatformChartBuilder
{
    public function __construct(
        private readonly ChartBuilderInterface $chartBuilder,
        private readonly PlatformAnalyticsService $platformService,
    ) {}

    public function buildModuleDistribution(): Chart
    {
        $rows = $this->platformService->getModuleStats();

        $chart = $this->chartBuilder->createChart(Chart::TYPE_BAR);
        $chart->setData([
            'labels'   => array_column($rows, 'name'),
            'datasets' => [[
                'label'           => 'Aktive Tenants',
                'data'            => array_column($rows, 'count'),
                'backgroundColor' => '#0d6efd',
                'borderRadius'    => 4,
            ]],
        ]);
        $chart->setOptions(['responsive' => true, 'indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]]]);
        return $chart;
    }

    public function buildRevenueOverTime(\DateTimeInterface $from, \DateTimeInterface $to): Chart
    {
        $stats = $this->platformService->getRevenueStats($from, $to);
        $rows  = $stats['overTime'];

        $chart = $this->chartBuilder->createChart(Chart::TYPE_LINE);
        $chart->setData([
            'labels'   => array_column($rows, 'day'),
            'datasets' => [[
                'label'           => 'SaaS-Umsatz (€)',
                'data'            => array_map(fn($r) => round((float) $r['gross'], 2), $rows),
                'borderColor'     => '#198754',
                'backgroundColor' => 'rgba(25,135,84,0.1)',
                'fill'            => true,
                'tension'         => 0.3,
            ]],
        ]);
        $chart->setOptions(['responsive' => true]);
        return $chart;
    }
}

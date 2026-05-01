<?php

namespace App\Service\Analytics\Chart;

use App\Dto\Analytics\DateRangeDto;
use App\Entity\Core\Tenant;
use App\Service\Analytics\Query\OrderAnalyticsQuery;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;

class RevenueChartBuilder
{
    public function __construct(
        private readonly ChartBuilderInterface $chartBuilder,
        private readonly OrderAnalyticsQuery $query,
    ) {}

    public function buildRevenueOverTime(Tenant $tenant, DateRangeDto $range): Chart
    {
        $stats = $this->query->getStats($tenant, $range->from, $range->to);
        $rows  = $stats['overTime'];

        $chart = $this->chartBuilder->createChart(Chart::TYPE_BAR);
        $chart->setData([
            'labels'   => array_column($rows, 'day'),
            'datasets' => [[
                'label'           => 'Umsatz (€)',
                'data'            => array_map(fn($r) => round((float) $r['gross'], 2), $rows),
                'backgroundColor' => '#198754',
                'borderRadius'    => 4,
            ]],
        ]);
        $chart->setOptions(['responsive' => true, 'plugins' => ['legend' => ['display' => false]]]);
        return $chart;
    }
}

<?php

namespace App\Service\Analytics\Chart;

use App\Dto\Analytics\DateRangeDto;
use App\Entity\Core\Tenant;
use App\Service\Analytics\Query\LeadAnalyticsQuery;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;

class LeadChartBuilder
{
    public function __construct(
        private readonly ChartBuilderInterface $chartBuilder,
        private readonly LeadAnalyticsQuery $query,
    ) {}

    public function buildLeadsOverTime(Tenant $tenant, DateRangeDto $range): Chart
    {
        $stats = $this->query->getStats($tenant, $range->from, $range->to);
        $rows  = $stats['overTime'];

        $chart = $this->chartBuilder->createChart(Chart::TYPE_LINE);
        $chart->setData([
            'labels'   => array_column($rows, 'day'),
            'datasets' => [[
                'label'           => 'Leads',
                'data'            => array_map(fn($r) => (int) $r['cnt'], $rows),
                'borderColor'     => '#0d6efd',
                'backgroundColor' => 'rgba(13,110,253,0.1)',
                'fill'            => true,
                'tension'         => 0.3,
            ]],
        ]);
        $chart->setOptions(['responsive' => true, 'plugins' => ['legend' => ['display' => false]]]);
        return $chart;
    }

    public function buildLeadsBySource(Tenant $tenant, DateRangeDto $range): Chart
    {
        $stats = $this->query->getStats($tenant, $range->from, $range->to);
        $rows  = $stats['bySource'];

        $chart = $this->chartBuilder->createChart(Chart::TYPE_DOUGHNUT);
        $chart->setData([
            'labels'   => array_column($rows, 'src'),
            'datasets' => [[
                'data'            => array_map(fn($r) => (int) $r['cnt'], $rows),
                'backgroundColor' => ['#0d6efd','#198754','#ffc107','#dc3545','#6f42c1','#0dcaf0','#fd7e14','#20c997','#6c757d','#adb5bd'],
            ]],
        ]);
        $chart->setOptions(['responsive' => true]);
        return $chart;
    }
}

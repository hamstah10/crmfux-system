<?php

namespace App\Service\Analytics\Chart;

use App\Dto\Analytics\DateRangeDto;
use App\Entity\Core\Tenant;
use App\Service\Analytics\Query\QuoteAnalyticsQuery;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;

class QuoteChartBuilder
{
    public function __construct(
        private readonly ChartBuilderInterface $chartBuilder,
        private readonly QuoteAnalyticsQuery $query,
    ) {}

    public function buildQuoteStatus(Tenant $tenant, DateRangeDto $range): Chart
    {
        $stats = $this->query->getStats($tenant, $range->from, $range->to);
        $rows  = $stats['byStatus'];

        $labelMap = ['draft' => 'Entwurf', 'sent' => 'Versendet', 'accepted' => 'Angenommen', 'rejected' => 'Abgelehnt', 'expired' => 'Abgelaufen'];
        $colorMap = ['draft' => '#6c757d', 'sent' => '#0dcaf0', 'accepted' => '#198754', 'rejected' => '#dc3545', 'expired' => '#ffc107'];

        $labels = [];
        $data   = [];
        $colors = [];
        foreach ($rows as $row) {
            $s = $row['status'] instanceof \BackedEnum ? $row['status']->value : (string) $row['status'];
            $labels[] = $labelMap[$s] ?? $s;
            $data[]   = (int) $row['cnt'];
            $colors[] = $colorMap[$s] ?? '#adb5bd';
        }

        $chart = $this->chartBuilder->createChart(Chart::TYPE_PIE);
        $chart->setData(['labels' => $labels, 'datasets' => [['data' => $data, 'backgroundColor' => $colors]]]);
        $chart->setOptions(['responsive' => true]);
        return $chart;
    }
}

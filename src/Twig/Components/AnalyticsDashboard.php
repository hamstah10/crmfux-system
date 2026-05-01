<?php

namespace App\Twig\Components;

use App\Dto\Analytics\DateRangeDto;
use App\Service\Analytics\Chart\LeadChartBuilder;
use App\Service\Analytics\Chart\QuoteChartBuilder;
use App\Service\Analytics\Chart\RevenueChartBuilder;
use App\Service\Analytics\Chart\VehicleChartBuilder;
use App\Service\Analytics\TenantAnalyticsService;
use App\Service\Tenant\TenantContext;
use App\Service\Tenant\TenantModuleChecker;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\Chartjs\Model\Chart;

#[AsLiveComponent('AnalyticsDashboard', template: 'components/AnalyticsDashboard.html.twig')]
class AnalyticsDashboard
{
    use DefaultActionTrait;

    #[LiveProp(writable: true)]
    public string $range = 'this_month';

    #[LiveProp(writable: true)]
    public string $from = '';

    #[LiveProp(writable: true)]
    public string $to = '';

    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly TenantModuleChecker $moduleChecker,
        private readonly TenantAnalyticsService $analyticsService,
        private readonly LeadChartBuilder $leadChartBuilder,
        private readonly QuoteChartBuilder $quoteChartBuilder,
        private readonly RevenueChartBuilder $revenueChartBuilder,
        private readonly VehicleChartBuilder $vehicleChartBuilder,
    ) {}

    private function getRange(): DateRangeDto
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        $tz     = $tenant?->getTimezone() ?? 'Europe/Berlin';

        if ($this->range === 'custom' && $this->from && $this->to) {
            return DateRangeDto::fromRequest($this->from, $this->to, $tz);
        }
        return DateRangeDto::preset($this->range, $tz);
    }

    public function getDateRange(): DateRangeDto
    {
        return $this->getRange();
    }

    public function getOverview(): array
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant) return [];
        return $this->analyticsService->getOverview($tenant, $this->getRange());
    }

    public function getLeadStats(): array
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant) return [];
        return $this->analyticsService->getLeadStats($tenant, $this->getRange());
    }

    public function getQuoteStats(): array
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant) return [];
        return $this->analyticsService->getQuoteStats($tenant, $this->getRange());
    }

    public function getOrderStats(): array
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant) return [];
        return $this->analyticsService->getOrderStats($tenant, $this->getRange());
    }

    public function getInvoiceStats(): array
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant) return [];
        return $this->analyticsService->getInvoiceStats($tenant, $this->getRange());
    }

    public function getPaymentStats(): array
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant) return [];
        return $this->analyticsService->getPaymentStats($tenant, $this->getRange());
    }

    public function getVehicleStats(): array
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant) return [];
        return $this->analyticsService->getVehicleStats($tenant, $this->getRange());
    }

    public function getCommStats(): array
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant) return [];
        return $this->analyticsService->getCommunicationStats($tenant, $this->getRange());
    }

    public function getLeadsOverTimeChart(): ?Chart
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant) return null;
        return $this->leadChartBuilder->buildLeadsOverTime($tenant, $this->getRange());
    }

    public function getLeadsBySourceChart(): ?Chart
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant) return null;
        return $this->leadChartBuilder->buildLeadsBySource($tenant, $this->getRange());
    }

    public function getRevenueChart(): ?Chart
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant) return null;
        return $this->revenueChartBuilder->buildRevenueOverTime($tenant, $this->getRange());
    }

    public function getQuoteStatusChart(): ?Chart
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant) return null;
        return $this->quoteChartBuilder->buildQuoteStatus($tenant, $this->getRange());
    }

    public function getTopMakesChart(): ?Chart
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant) return null;
        return $this->vehicleChartBuilder->buildTopMakes($tenant, $this->getRange());
    }

    public function getTopStagesChart(): ?Chart
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant) return null;
        return $this->vehicleChartBuilder->buildTopStages($tenant, $this->getRange());
    }

    public function hasVehicleApi(): bool
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        return $tenant !== null && $this->moduleChecker->hasModule($tenant, 'vehicle_api');
    }

    public function hasWidget(): bool
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        return $tenant !== null && $this->moduleChecker->hasModule($tenant, 'website_widget');
    }

    public function hasCommunication(): bool
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        return $tenant !== null && $this->moduleChecker->hasModule($tenant, 'communication');
    }

    #[LiveAction]
    public function changeRange(string $range): void
    {
        $this->range = $range;
        $this->from  = '';
        $this->to    = '';
    }

    #[LiveAction]
    public function refresh(): void {}
}

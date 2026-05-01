<?php

namespace App\Service\Analytics;

use App\Dto\Analytics\ConversionFunnelDto;
use App\Dto\Analytics\DateRangeDto;
use App\Entity\Core\Tenant;
use App\Service\Analytics\Query\CommunicationAnalyticsQuery;
use App\Service\Analytics\Query\InvoiceAnalyticsQuery;
use App\Service\Analytics\Query\LeadAnalyticsQuery;
use App\Service\Analytics\Query\OrderAnalyticsQuery;
use App\Service\Analytics\Query\PaymentAnalyticsQuery;
use App\Service\Analytics\Query\QuoteAnalyticsQuery;
use App\Service\Analytics\Query\VehicleAnalyticsQuery;
use App\Service\Analytics\Query\WidgetAnalyticsQuery;

class TenantAnalyticsService
{
    public function __construct(
        private readonly LeadAnalyticsQuery $leadQuery,
        private readonly QuoteAnalyticsQuery $quoteQuery,
        private readonly OrderAnalyticsQuery $orderQuery,
        private readonly InvoiceAnalyticsQuery $invoiceQuery,
        private readonly PaymentAnalyticsQuery $paymentQuery,
        private readonly VehicleAnalyticsQuery $vehicleQuery,
        private readonly WidgetAnalyticsQuery $widgetQuery,
        private readonly CommunicationAnalyticsQuery $communicationQuery,
    ) {}

    public function getOverview(Tenant $tenant, DateRangeDto $range): array
    {
        $leads   = $this->leadQuery->getStats($tenant, $range->from, $range->to);
        $quotes  = $this->quoteQuery->getStats($tenant, $range->from, $range->to);
        $orders  = $this->orderQuery->getStats($tenant, $range->from, $range->to);
        $invoices = $this->invoiceQuery->getStats($tenant, $range->from, $range->to);
        $payments = $this->paymentQuery->getStats($tenant, $range->from, $range->to);

        $funnel = new ConversionFunnelDto();
        $funnel->leads     = $leads['total'];
        $funnel->qualified = (int) collect_status($leads['byStatus'], 'qualified');
        $funnel->quotes    = $quotes['total'];
        $funnel->orders    = $orders['total'];
        $funnel->paid      = (int) collect_status($invoices['byStatus'], 'paid');

        return [
            'leads_total'      => $leads['total'],
            'leads_conversion' => $leads['conversionRate'],
            'quotes_total'     => $quotes['total'],
            'quotes_accepted'  => $quotes['accepted'],
            'quotes_won_value' => $quotes['wonValue'],
            'orders_total'     => $orders['total'],
            'orders_revenue'   => $orders['revenue'],
            'invoices_open'    => $invoices['open'],
            'invoices_paid'    => $invoices['paid'],
            'payments_pending' => $payments['pendingCount'],
            'funnel'           => $funnel,
        ];
    }

    public function getLeadStats(Tenant $tenant, DateRangeDto $range): array
    {
        return $this->leadQuery->getStats($tenant, $range->from, $range->to);
    }

    public function getQuoteStats(Tenant $tenant, DateRangeDto $range): array
    {
        return $this->quoteQuery->getStats($tenant, $range->from, $range->to);
    }

    public function getOrderStats(Tenant $tenant, DateRangeDto $range): array
    {
        return $this->orderQuery->getStats($tenant, $range->from, $range->to);
    }

    public function getInvoiceStats(Tenant $tenant, DateRangeDto $range): array
    {
        return $this->invoiceQuery->getStats($tenant, $range->from, $range->to);
    }

    public function getPaymentStats(Tenant $tenant, DateRangeDto $range): array
    {
        return $this->paymentQuery->getStats($tenant, $range->from, $range->to);
    }

    public function getVehicleStats(Tenant $tenant, DateRangeDto $range): array
    {
        return $this->vehicleQuery->getStats($tenant, $range->from, $range->to);
    }

    public function getWidgetStats(Tenant $tenant, DateRangeDto $range): array
    {
        return $this->widgetQuery->getStats($tenant, $range->from, $range->to);
    }

    public function getCommunicationStats(Tenant $tenant, DateRangeDto $range): array
    {
        return $this->communicationQuery->getStats($tenant, $range->from, $range->to);
    }
}

function collect_status(array $byStatus, string $key): int
{
    foreach ($byStatus as $row) {
        $v = $row['status'] instanceof \BackedEnum ? $row['status']->value : (string) $row['status'];
        if ($v === $key) return (int) $row['cnt'];
    }
    return 0;
}

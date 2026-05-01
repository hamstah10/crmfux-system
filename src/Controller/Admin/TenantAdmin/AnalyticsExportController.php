<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Dto\Analytics\DateRangeDto;
use App\Entity\CRM\Lead;
use App\Entity\CRM\Order;
use App\Entity\Billing\Invoice;
use App\Entity\VehicleData\StageSelection;
use App\Service\Tenant\TenantContext;
use App\Service\Tenant\TenantModuleChecker;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_TENANT_ADMIN')]
class AnalyticsExportController extends AbstractController
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly TenantModuleChecker $moduleChecker,
        private readonly EntityManagerInterface $em,
    ) {}

    private function getRange(Request $request, string $tz): DateRangeDto
    {
        return DateRangeDto::fromRequest(
            $request->query->get('from'),
            $request->query->get('to'),
            $tz,
        );
    }

    private function csvResponse(string $filename, array $headers, \Generator|\Closure $rows): StreamedResponse
    {
        $response = new StreamedResponse(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($handle, $headers, ';');
            foreach ($rows() as $row) {
                fputcsv($handle, $row, ';');
            }
            fclose($handle);
        });
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
        return $response;
    }

    public function exportLeads(Request $request): StreamedResponse
    {
        $tenant = $this->tenantContext->requireTenant();
        $range  = $this->getRange($request, $tenant->getTimezone() ?? 'Europe/Berlin');

        $leads = $this->em->createQueryBuilder()
            ->select('l')
            ->from(Lead::class, 'l')
            ->leftJoin('l.assignedUser', 'u')
            ->where('IDENTITY(l.tenant) = :tenantId')
            ->andWhere('l.createdAt BETWEEN :from AND :to')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY)
            ->setParameter('from', $range->from)
            ->setParameter('to', $range->to)
            ->orderBy('l.createdAt', 'DESC')
            ->getQuery()->toIterable();

        return $this->csvResponse('leads.csv', ['Datum', 'Leadnr.', 'Quelle', 'Status', 'Name/Firma', 'Fahrzeug', 'Stage', 'Zuständig'], function () use ($leads) {
            foreach ($leads as $l) {
                yield [
                    $l->getCreatedAt()->format('d.m.Y'),
                    $l->getLeadNumber() ?? '',
                    $l->getSource() ?? '',
                    $l->getStatus()->label(),
                    trim($l->getFirstName() . ' ' . $l->getLastName()) ?: ($l->getCompanyName() ?? ''),
                    trim(($l->getVehicleMake() ?? '') . ' ' . ($l->getVehicleModel() ?? '')),
                    $l->getRequestedStage() ?? '',
                    $l->getAssignedUser()?->getFullName() ?? '',
                ];
            }
        });
    }

    public function exportOrders(Request $request): StreamedResponse
    {
        $tenant = $this->tenantContext->requireTenant();
        $range  = $this->getRange($request, $tenant->getTimezone() ?? 'Europe/Berlin');

        $orders = $this->em->createQueryBuilder()
            ->select('o')
            ->from(Order::class, 'o')
            ->leftJoin('o.customer', 'c')
            ->leftJoin('o.vehicle', 'v')
            ->where('IDENTITY(o.tenant) = :tenantId')
            ->andWhere('o.createdAt BETWEEN :from AND :to')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY)
            ->setParameter('from', $range->from)
            ->setParameter('to', $range->to)
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()->toIterable();

        return $this->csvResponse('orders.csv', ['Datum', 'Auftragsnr.', 'Status', 'Kunde', 'Fahrzeug', 'Betrag Brutto', 'Zahlungsstatus'], function () use ($orders) {
            foreach ($orders as $o) {
                yield [
                    $o->getCreatedAt()->format('d.m.Y'),
                    $o->getOrderNumber() ?? '',
                    $o->getStatus()->label(),
                    (string) ($o->getCustomer() ?? ''),
                    (string) ($o->getVehicle() ?? ''),
                    number_format((float) $o->getTotalGross(), 2, ',', '.') . ' €',
                    $o->getPaymentStatus()->label(),
                ];
            }
        });
    }

    public function exportRevenue(Request $request): StreamedResponse
    {
        $tenant = $this->tenantContext->requireTenant();
        $range  = $this->getRange($request, $tenant->getTimezone() ?? 'Europe/Berlin');

        $invoices = $this->em->createQueryBuilder()
            ->select('i')
            ->from(Invoice::class, 'i')
            ->leftJoin('i.customer', 'c')
            ->where('IDENTITY(i.tenant) = :tenantId')
            ->andWhere('i.createdAt BETWEEN :from AND :to')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY)
            ->setParameter('from', $range->from)
            ->setParameter('to', $range->to)
            ->orderBy('i.createdAt', 'DESC')
            ->getQuery()->toIterable();

        return $this->csvResponse('revenue.csv', ['Datum', 'Rechnungsnr.', 'Kunde', 'Netto', 'MwSt', 'Brutto', 'Status'], function () use ($invoices) {
            foreach ($invoices as $i) {
                yield [
                    $i->getCreatedAt()->format('d.m.Y'),
                    $i->getInvoiceNumber() ?? '',
                    $i->getCustomerNameSnapshot() ?? (string) ($i->getCustomer() ?? ''),
                    number_format((float) $i->getNetAmount(), 2, ',', '.') . ' €',
                    number_format((float) $i->getTaxAmount(), 2, ',', '.') . ' €',
                    number_format((float) $i->getGrossAmount(), 2, ',', '.') . ' €',
                    $i->getStatus()->label(),
                ];
            }
        });
    }

    public function exportVehicles(Request $request): StreamedResponse
    {
        $tenant = $this->tenantContext->requireTenant();
        $range  = $this->getRange($request, $tenant->getTimezone() ?? 'Europe/Berlin');

        $rows = $this->em->createQueryBuilder()
            ->select('s.stageName, v.make, v.model, v.engine, AVG(s.stockHp) as avg_stock_hp, AVG(s.tunedHp) as avg_tuned_hp, AVG(s.stockNm) as avg_stock_nm, AVG(s.tunedNm) as avg_tuned_nm, COUNT(s.id) as cnt')
            ->from(StageSelection::class, 's')
            ->leftJoin('s.vehicle', 'v')
            ->where('IDENTITY(s.tenant) = :tenantId')
            ->andWhere('s.createdAt BETWEEN :from AND :to')
            ->setParameter('tenantId', $tenant->getId()->toBinary(), ParameterType::BINARY)
            ->setParameter('from', $range->from)
            ->setParameter('to', $range->to)
            ->groupBy('s.stageName', 'v.make', 'v.model', 'v.engine')
            ->orderBy('cnt', 'DESC')
            ->getQuery()->toIterable();

        return $this->csvResponse('vehicles.csv', ['Marke', 'Modell', 'Motor', 'Stage', 'Serien-PS', 'Tuning-PS', 'Serien-Nm', 'Tuning-Nm', 'Anzahl'], function () use ($rows) {
            foreach ($rows as $r) {
                yield [
                    $r['make'] ?? '',
                    $r['model'] ?? '',
                    $r['engine'] ?? '',
                    $r['stageName'],
                    $r['avg_stock_hp'] ? round($r['avg_stock_hp']) : '',
                    $r['avg_tuned_hp'] ? round($r['avg_tuned_hp']) : '',
                    $r['avg_stock_nm'] ? round($r['avg_stock_nm']) : '',
                    $r['avg_tuned_nm'] ? round($r['avg_tuned_nm']) : '',
                    (int) $r['cnt'],
                ];
            }
        });
    }
}

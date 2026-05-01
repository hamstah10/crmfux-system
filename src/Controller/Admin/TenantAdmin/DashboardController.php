<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\CRM\Appointment;
use App\Entity\CRM\Customer;
use App\Entity\CRM\Lead;
use App\Entity\CRM\Order;
use App\Entity\CRM\Quote;
use App\Entity\CRM\Vehicle;
use App\Entity\VehicleData\VehicleApiConnection;
use App\Entity\Widget\WidgetSubmission;
use App\Enum\AppointmentStatus;
use App\Enum\LeadStatus;
use App\Enum\OrderStatus;
use App\Enum\PaymentStatus;
use App\Enum\QuoteStatus;
use App\Repository\FollowUpRepository;
use App\Service\Tenant\TenantContext;
use App\Service\Tenant\TenantModuleChecker;
use App\Entity\VehicleData\ServiceType;
use App\Entity\VehicleData\StageSelection;
use App\Service\VehicleData\VehicleApiClient;
use App\Service\VehicleData\VehicleApiCryptoService;
use App\Service\VehicleData\VehicleDataMapperService;
use App\Service\VehicleData\VehicleDataService;
use App\Service\Widget\WidgetConfigService;
use App\Entity\Billing\Payment;
use App\Entity\Communication\AutomationRule;
use App\Service\Analytics\TenantAnalyticsService;
use App\Dto\Analytics\DateRangeDto;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AdminDashboard(routePath: '/app', routeName: 'tenant_admin_')]
#[IsGranted('ROLE_TENANT_USER')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TenantContext $tenantContext,
        private readonly FollowUpRepository $followUpRepository,
        private readonly TenantModuleChecker $moduleChecker,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly VehicleDataSearchController $vehicleDataSearchCtrl,
        private readonly WidgetConfigService $widgetConfigService,
        private readonly WidgetSettingsController $widgetSettingsCtrl,
        private readonly CommunicationSettingsController $communicationSettingsCtrl,
        private readonly PaymentSettingsController $paymentSettingsCtrl,
        private readonly LexofficeSettingsController $lexofficeSettingsCtrl,
        private readonly AnalyticsController $analyticsCtrl,
        private readonly AnalyticsExportController $analyticsExportCtrl,
        private readonly TenantAnalyticsService $analyticsService,
        private readonly AccountModulesController $accountModulesCtrl,
    ) {}

    public function index(): Response
    {
        $tenant = $this->tenantContext->getCurrentTenant();

        $stats = [];
        if ($tenant !== null) {
            $now  = new \DateTimeImmutable();
            $eod  = new \DateTimeImmutable('tomorrow');

            // Leads
            $stats['leads']     = $this->em->getRepository(Lead::class)->count(['tenant' => $tenant]);
            $stats['new_leads'] = $this->em->getRepository(Lead::class)->countByTenantAndStatus($tenant, LeadStatus::New);

            // Customers & Vehicles
            $stats['customers'] = $this->em->getRepository(Customer::class)->count(['tenant' => $tenant]);
            $stats['vehicles']  = $this->em->getRepository(Vehicle::class)->count(['tenant' => $tenant]);

            // Quotes
            $stats['open_quotes'] = $this->em->getRepository(Quote::class)
                ->createQueryBuilder('q')
                ->select('COUNT(q.id)')
                ->andWhere('q.tenant = :t')
                ->andWhere('q.status IN (:statuses)')
                ->setParameter('t', $tenant->getId()->toBinary())
                ->setParameter('statuses', [QuoteStatus::Draft, QuoteStatus::Sent])
                ->getQuery()->getSingleScalarResult();

            // Orders
            $stats['open_orders'] = $this->em->getRepository(Order::class)->count([
                'tenant' => $tenant,
                'status' => OrderStatus::Pending,
            ]);
            $stats['open_payments'] = $this->em->getRepository(Order::class)
                ->createQueryBuilder('o')
                ->select('COUNT(o.id)')
                ->andWhere('o.tenant = :t')
                ->andWhere('o.paymentStatus != :paid')
                ->andWhere('o.status != :cancelled')
                ->setParameter('t', $tenant->getId()->toBinary())
                ->setParameter('paid', PaymentStatus::Paid)
                ->setParameter('cancelled', OrderStatus::Cancelled)
                ->getQuery()->getSingleScalarResult();

            // Appointments today
            $stats['appointments_today'] = $this->em->getRepository(Appointment::class)
                ->createQueryBuilder('a')
                ->select('COUNT(a.id)')
                ->andWhere('a.tenant = :t')
                ->andWhere('a.scheduledAt >= :start')
                ->andWhere('a.scheduledAt < :end')
                ->andWhere('a.status != :cancelled')
                ->setParameter('t', $tenant->getId()->toBinary())
                ->setParameter('start', new \DateTimeImmutable('today'))
                ->setParameter('end', $eod)
                ->setParameter('cancelled', AppointmentStatus::Cancelled)
                ->getQuery()->getSingleScalarResult();

            // Follow-ups
            $stats['followups_overdue'] = $this->followUpRepository->countOverdue($tenant);
            $stats['followups_today']   = $this->followUpRepository->countDueToday($tenant);

            // Upcoming appointments list
            $stats['upcoming_appointments'] = $this->em->getRepository(Appointment::class)
                ->createQueryBuilder('a')
                ->andWhere('a.tenant = :t')
                ->andWhere('a.scheduledAt >= :now')
                ->andWhere('a.status != :cancelled')
                ->setParameter('t', $tenant->getId()->toBinary())
                ->setParameter('now', $now)
                ->setParameter('cancelled', AppointmentStatus::Cancelled)
                ->orderBy('a.scheduledAt', 'ASC')
                ->setMaxResults(5)
                ->getQuery()->getResult();

            // Follow-ups due today/overdue list
            $stats['due_followups'] = $this->followUpRepository->findDueToday($tenant);

            // Analytics mini KPIs (last 7 days)
            $hasAnalytics = $this->moduleChecker->hasModule($tenant, 'analytics');
            if ($hasAnalytics) {
                $last7 = DateRangeDto::preset('last_7_days', $tenant->getTimezone() ?? 'Europe/Berlin');
                $analyticsOverview = $this->analyticsService->getOverview($tenant, $last7);
                $stats['analytics_leads_7d']    = $analyticsOverview['leads_total'];
                $stats['analytics_revenue_7d']  = $analyticsOverview['orders_revenue'];
                $stats['analytics_conversion']  = $analyticsOverview['leads_conversion'];
                $stats['analytics_invoices_open'] = $analyticsOverview['invoices_open'];
                $stats['has_analytics'] = true;
            }

            // Widget stats
            $hasWidget = $this->moduleChecker->hasModule($tenant, 'website_widget');
            if ($hasWidget) {
                $todayStart = new \DateTimeImmutable('today');
                $weekStart  = new \DateTimeImmutable('monday this week');

                $stats['widget_leads_today'] = $this->em->getRepository(WidgetSubmission::class)
                    ->createQueryBuilder('ws')
                    ->select('COUNT(ws.id)')
                    ->andWhere('ws.tenant = :t')
                    ->andWhere('ws.status = :s')
                    ->andWhere('ws.createdAt >= :start')
                    ->setParameter('t', $tenant->getId()->toBinary())
                    ->setParameter('s', WidgetSubmission::STATUS_LEAD_CREATED)
                    ->setParameter('start', $todayStart)
                    ->getQuery()->getSingleScalarResult();

                $stats['widget_leads_week'] = $this->em->getRepository(WidgetSubmission::class)
                    ->createQueryBuilder('ws')
                    ->select('COUNT(ws.id)')
                    ->andWhere('ws.tenant = :t')
                    ->andWhere('ws.status = :s')
                    ->andWhere('ws.createdAt >= :start')
                    ->setParameter('t', $tenant->getId()->toBinary())
                    ->setParameter('s', WidgetSubmission::STATUS_LEAD_CREATED)
                    ->setParameter('start', $weekStart)
                    ->getQuery()->getSingleScalarResult();

                $stats['widget_submissions_recent'] = $this->em->getRepository(WidgetSubmission::class)
                    ->createQueryBuilder('ws')
                    ->andWhere('ws.tenant = :t')
                    ->setParameter('t', $tenant->getId()->toBinary())
                    ->orderBy('ws.createdAt', 'DESC')
                    ->setMaxResults(5)
                    ->getQuery()->getResult();

                $stats['has_widget'] = true;
            }
        }

        return $this->render('admin/tenant/dashboard.html.twig', $stats);
    }

    public function configureDashboard(): Dashboard
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        $title  = $tenant ? htmlspecialchars($tenant->getName()) : 'TuningFlow';

        return Dashboard::new()
            ->setTitle($title . ' <span style="color:#e8472a;font-size:12px">CRM</span>')
            ->setLocales(['de']);
    }

    public function configureAssets(): Assets
    {
        return Assets::new()
            ->addAssetMapperEntry('admin');
    }

    public function configureMenuItems(): iterable
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        $hasVehicleApi = $tenant !== null && $this->moduleChecker->hasModule($tenant, 'vehicle_api');

        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-home');
        yield MenuItem::section('CRM');
        yield MenuItem::linkTo(LeadCrudController::class, 'Leads', 'fa fa-funnel-dollar');
        yield MenuItem::linkTo(CustomerCrudController::class, 'Kunden', 'fa fa-address-book');
        yield MenuItem::linkTo(VehicleCrudController::class, 'Fahrzeuge', 'fa fa-car');
        yield MenuItem::section('Aufträge');
        yield MenuItem::linkTo(QuoteCrudController::class, 'Angebote', 'fa fa-file-invoice');
        yield MenuItem::linkTo(OrderCrudController::class, 'Aufträge', 'fa fa-clipboard-list');
        yield MenuItem::linkTo(AppointmentCrudController::class, 'Termine', 'fa fa-calendar-alt');
        yield MenuItem::section('Abrechnung');
        yield MenuItem::linkTo(InvoiceCrudController::class, 'Rechnungen', 'fa fa-file-invoice-dollar');
        yield MenuItem::linkTo(InvoiceSyncLogCrudController::class, 'Rechnungs-Sync-Logs', 'fa fa-right-left');
        yield MenuItem::linkTo(PaymentCrudController::class, 'Zahlungen', 'fa fa-euro-sign');
        yield MenuItem::linkToUrl('Zahlungseinstellungen', 'fa fa-cog', '/app?routeName=tenant_admin__payment_settings');
        yield MenuItem::linkToUrl('Lexoffice', 'fa fa-plug', '/app?routeName=tenant_admin__lexoffice_settings');
        yield MenuItem::section('Aktivität');
        yield MenuItem::linkTo(FollowUpCrudController::class, 'Follow-ups', 'fa fa-tasks');
        yield MenuItem::linkTo(NoteCrudController::class, 'Notizen', 'fa fa-sticky-note');

        if ($hasVehicleApi) {
            $apiSearchUrl = '/app?routeName=tenant_admin__vehicle_data_search';
            $apiSettingsUrl = '/app?routeName=tenant_admin__vehicle_api_settings';

            yield MenuItem::section('Fahrzeugdaten');
            yield MenuItem::linkToUrl('API Suche', 'fa fa-search', $apiSearchUrl);
            yield MenuItem::linkTo(ServiceTypeCrudController::class, 'Service-Typen', 'fa fa-list');
            yield MenuItem::linkTo(StageSelectionCrudController::class, 'Stage-Auswahlen', 'fa fa-sliders-h');
            yield MenuItem::linkTo(ApiVehicleReferenceCrudController::class, 'API-Referenzen', 'fa fa-link');
            yield MenuItem::section('Einstellungen');
            yield MenuItem::linkToUrl('Vehicle-API', 'fa fa-cog', $apiSettingsUrl);
        }

        $hasWidgetModule = $tenant !== null && $this->moduleChecker->hasModule($tenant, 'website_widget');
        if ($hasWidgetModule) {
            $widgetSettingsUrl = '/app?routeName=tenant_admin__widget_settings';
            yield MenuItem::section('Website Widget');
            yield MenuItem::linkTo(WidgetSubmissionCrudController::class, 'Anfragen', 'fa fa-inbox');
            yield MenuItem::linkToUrl('Widget-Einstellungen', 'fa fa-cog', $widgetSettingsUrl);
        }

        $hasCommunication = $tenant !== null && $this->moduleChecker->hasModule($tenant, 'communication');
        if ($hasCommunication) {
            $communicationSettingsUrl = '/app?routeName=tenant_admin__communication_settings';
            yield MenuItem::section('Kommunikation');
            yield MenuItem::linkTo(EmailTemplateCrudController::class, 'E-Mail-Vorlagen', 'fa fa-envelope-open-text');
            yield MenuItem::linkTo(AutomationRuleCrudController::class, 'Automations-Regeln', 'fa fa-robot');
            yield MenuItem::linkTo(CommunicationLogCrudController::class, 'Kommunikations-Log', 'fa fa-history');
            yield MenuItem::linkToUrl('Kommunikations-Einstellungen', 'fa fa-cog', $communicationSettingsUrl);
        }

        $hasCatalog = $tenant !== null && $this->moduleChecker->hasModule($tenant, 'catalog');
        if ($hasCatalog) {
            yield MenuItem::section('Katalog');
            yield MenuItem::linkTo(CatalogItemCrudController::class, 'Produkte & Dienstleistungen', 'fa fa-box-open');
            yield MenuItem::linkTo(CatalogCategoryCrudController::class, 'Kategorien', 'fa fa-folder-open');
            yield MenuItem::linkTo(CatalogTagCrudController::class, 'Tags', 'fa fa-tags');
            yield MenuItem::linkTo(CatalogMediaCrudController::class, 'Medien', 'fa fa-photo-video');
        }

        $hasAnalytics = $tenant !== null && $this->moduleChecker->hasModule($tenant, 'analytics');
        if ($hasAnalytics) {
            $analyticsUrl = '/app?routeName=tenant_admin__analytics';
            yield MenuItem::section('Analytics');
            yield MenuItem::linkToUrl('Auswertungen', 'fa fa-chart-bar', $analyticsUrl);
        }

        if ($this->isGranted('ROLE_TENANT_ADMIN')) {
            yield MenuItem::section('Mein Konto');
            yield MenuItem::linkToUrl('Mein Paket & Module', 'fa fa-cube', '/app?routeName=tenant_admin__account_modules');
        }

        if ($this->isGranted('IS_IMPERSONATOR')) {
            yield MenuItem::section('Impersonation');
            yield MenuItem::linkToUrl('Zurueck zu Superadmin', 'fa fa-user-secret', '/dashboard?_switch_user=_exit');
        }

        yield MenuItem::section('');
        yield MenuItem::linkToLogout('Abmelden', 'fa fa-sign-out');
    }

    #[AdminRoute(path: '/vehicle-data/search', name: 'vehicle_data_search')]
    public function vehicleDataSearch(Request $request): Response
    {
        if (!$request->query->has('routeName')) {
            return $this->redirect('/app?routeName=tenant_admin__vehicle_data_search');
        }
        return $this->vehicleDataSearchCtrl->search($request);
    }

    #[AdminRoute(path: '/vehicle-data/engine-details', name: 'vehicle_data_engine_details')]
    public function vehicleDataEngineDetails(Request $request): Response
    {
        $engineId = $request->query->get('engineId', '');
        if (!$request->query->has('routeName')) {
            return $this->redirect('/app?routeName=tenant_admin__vehicle_data_engine_details&engineId=' . urlencode($engineId));
        }
        return $this->vehicleDataSearchCtrl->engineDetails($engineId, $request);
    }

    #[AdminRoute(path: '/vehicle-data/create-lead', name: 'vehicle_data_create_lead')]
    public function vehicleDataCreateLead(Request $request): Response
    {
        $engineId = $request->query->get('engineId', '');
        if (!$request->query->has('routeName')) {
            return $this->redirect('/app?routeName=tenant_admin__vehicle_data_create_lead&engineId=' . urlencode($engineId));
        }
        if ($request->isMethod('POST')) {
            return $this->vehicleDataSearchCtrl->createLead($engineId, $request);
        }
        return $this->vehicleDataSearchCtrl->createLeadForm($engineId, $request);
    }

    #[AdminRoute(path: '/vehicle-data/create-vehicle', name: 'vehicle_data_create_vehicle')]
    public function vehicleDataCreateVehicle(Request $request): Response
    {
        $engineId = $request->query->get('engineId', '');
        if (!$request->query->has('routeName')) {
            return $this->redirect('/app?routeName=tenant_admin__vehicle_data_create_vehicle&engineId=' . urlencode($engineId));
        }
        if ($request->isMethod('POST')) {
            return $this->vehicleDataSearchCtrl->createVehicle($engineId, $request);
        }
        return $this->vehicleDataSearchCtrl->createVehicleForm($engineId, $request);
    }

    #[AdminRoute(path: '/vehicle-data/apply-to-vehicle', name: 'vehicle_data_apply_to_vehicle')]
    public function vehicleDataApplyToVehicle(Request $request): Response
    {
        $engineId  = $request->query->get('engineId', '');
        $vehicleId = $request->query->get('vehicleId', '');
        if (!$request->query->has('routeName')) {
            return $this->redirect('/app?routeName=tenant_admin__vehicle_data_apply_to_vehicle&engineId=' . urlencode($engineId) . '&vehicleId=' . urlencode($vehicleId));
        }
        if ($request->isMethod('POST')) {
            return $this->vehicleDataSearchCtrl->applyToVehicle($vehicleId, $engineId, $request);
        }
        return $this->vehicleDataSearchCtrl->applyToVehicleForm($vehicleId, $engineId, $request);
    }

    #[AdminRoute(path: '/vehicle-data/add-stage-to-quote', name: 'vehicle_data_add_stage_to_quote')]
    public function vehicleDataAddStageToQuote(Request $request): Response
    {
        $engineId = $request->query->get('engineId', '');
        $quoteId  = $request->query->get('quoteId', '');
        if (!$request->query->has('routeName')) {
            return $this->redirect('/app?routeName=tenant_admin__vehicle_data_add_stage_to_quote&engineId=' . urlencode($engineId) . '&quoteId=' . urlencode($quoteId));
        }
        if ($request->isMethod('POST')) {
            return $this->vehicleDataSearchCtrl->addStageToQuote($quoteId, $engineId, $request);
        }
        return $this->vehicleDataSearchCtrl->addStageToQuoteForm($quoteId, $engineId, $request);
    }

    #[AdminRoute(path: '/settings/widget', name: 'widget_settings')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function widgetSettings(Request $request): Response
    {
        if (!$request->query->has('routeName')) {
            return $this->redirect('/app?routeName=tenant_admin__widget_settings');
        }
        return $this->widgetSettingsCtrl->__invoke(
            $request,
            $this->tenantContext,
            $this->moduleChecker,
            $this->widgetConfigService,
            $this->em,
        );
    }

    #[AdminRoute(path: '/settings/communication', name: 'communication_settings')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function communicationSettings(Request $request): Response
    {
        if (!$request->query->has('routeName')) {
            return $this->redirect('/app?routeName=tenant_admin__communication_settings');
        }
        return $this->communicationSettingsCtrl->__invoke(
            $request,
            $this->tenantContext,
            $this->moduleChecker,
            $this->em,
        );
    }

    #[AdminRoute(path: '/settings/payment', name: 'payment_settings')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function paymentSettings(Request $request, \App\Service\Billing\PaymentService $paymentService, EntityManagerInterface $em): Response
    {
        if (!$request->query->has('routeName')) {
            return $this->redirect('/app?routeName=tenant_admin__payment_settings');
        }
        return $this->paymentSettingsCtrl->__invoke($request, $this->tenantContext, $paymentService, $em);
    }

    #[AdminRoute(path: '/settings/lexoffice', name: 'lexoffice_settings')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function lexofficeSettings(
        Request $request,
        \App\Service\Billing\LexofficeApiClient $apiClient,
        EntityManagerInterface $em,
    ): Response {
        if (!$request->query->has('routeName')) {
            return $this->redirect('/app?routeName=tenant_admin__lexoffice_settings');
        }

        return $this->lexofficeSettingsCtrl->__invoke($request, $this->tenantContext, $apiClient, $em);
    }

    #[AdminRoute(path: '/settings/vehicle-api', name: 'vehicle_api_settings')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function vehicleApiSettings(
        Request $request,
        TenantModuleChecker $moduleChecker,
        VehicleApiCryptoService $cryptoService,
        VehicleApiClient $apiClient,
        EntityManagerInterface $em,
    ): Response {
        if (!$request->query->has('routeName')) {
            return $this->redirect('/app?routeName=tenant_admin__vehicle_api_settings');
        }

        $tenant = $this->tenantContext->requireTenant();
        $moduleActive = $moduleChecker->hasModule($tenant, 'vehicle_api');

        $connection = $em->getRepository(VehicleApiConnection::class)->findOneBy(['tenant' => $tenant]);
        if (!$connection instanceof VehicleApiConnection) {
            $connection = new VehicleApiConnection();
            $connection->setTenant($tenant);
            $em->persist($connection);
            $em->flush();
        }

        if ($request->isMethod('POST') && $moduleActive) {
            $connection->setBaseUrl((string)($request->request->get('baseUrl') ?: 'https://verwaltung.tuningfux.de'));
            $connection->setTokenId($request->request->get('tokenId'));
            $connection->setContextKey($request->request->get('contextKey'));
            $connection->setPoolKey($request->request->get('poolKey'));
            $connection->setIsActive($request->request->getBoolean('isActive'));

            $token = trim((string)$request->request->get('apiToken', ''));
            if ($token !== '') {
                $connection->setApiTokenEncrypted($cryptoService->encrypt($token));
            }

            if ($request->request->getBoolean('testConnection')) {
                $ok = $apiClient->testConnection($tenant);
                if ($ok) {
                    $connection->setStatus(VehicleApiConnection::STATUS_CONNECTED);
                    $connection->setLastSuccessAt(new \DateTimeImmutable());
                    $connection->setLastErrorMessage(null);
                    $this->addFlash('success', 'Vehicle-API Verbindung erfolgreich getestet.');
                } else {
                    $this->addFlash('danger', 'Vehicle-API Verbindungstest fehlgeschlagen.');
                }
            }

            $em->flush();
            return $this->redirectToRoute('tenant_admin__vehicle_api_settings');
        }

        return $this->render('admin/tenant/settings/vehicle_api.html.twig', [
            'connection' => $connection,
            'moduleActive' => $moduleActive,
            'maskedTokenId' => $connection->getMaskedTokenId(),
        ]);
    }

    #[AdminRoute(path: '/analytics', name: 'analytics')]
    #[IsGranted('ROLE_TENANT_USER')]
    public function analytics(Request $request, \App\Service\Tenant\TenantModuleChecker $moduleChecker): Response
    {
        if (!$request->query->has('routeName')) {
            return $this->redirect('/app?routeName=tenant_admin__analytics');
        }
        return $this->analyticsCtrl->__invoke($this->tenantContext, $moduleChecker);
    }

    #[AdminRoute(path: '/analytics/export/leads', name: 'analytics_export_leads')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function analyticsExportLeads(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return $this->analyticsExportCtrl->exportLeads($request);
    }

    #[AdminRoute(path: '/analytics/export/orders', name: 'analytics_export_orders')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function analyticsExportOrders(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return $this->analyticsExportCtrl->exportOrders($request);
    }

    #[AdminRoute(path: '/analytics/export/revenue', name: 'analytics_export_revenue')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function analyticsExportRevenue(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return $this->analyticsExportCtrl->exportRevenue($request);
    }

    #[AdminRoute(path: '/analytics/export/vehicles', name: 'analytics_export_vehicles')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function analyticsExportVehicles(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return $this->analyticsExportCtrl->exportVehicles($request);
    }

    // ── Account / Module / Mock-Checkout ──────────────────────────────────────

    #[AdminRoute(path: '/account/modules', name: 'account_modules')]
    #[IsGranted('ROLE_TENANT_USER')]
    public function accountModules(): Response
    {
        return $this->accountModulesCtrl->index();
    }

    #[AdminRoute(path: '/account/modules/upgrade', name: 'account_modules_upgrade')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function accountModulesUpgrade(Request $request): Response
    {
        return $this->accountModulesCtrl->upgrade($request);
    }

    #[AdminRoute(path: '/account/modules/upgrade/{moduleKey}', name: 'account_modules_upgrade_key')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function accountModulesUpgradeByKey(string $moduleKey): Response
    {
        return $this->accountModulesCtrl->upgradeModule($moduleKey);
    }

    #[AdminRoute(path: '/account/modules/checkout', name: 'account_modules_checkout')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function accountModulesCheckout(Request $request): Response
    {
        return $this->accountModulesCtrl->checkoutModule($request);
    }

    #[AdminRoute(path: '/account/modules/checkout/{moduleKey}', name: 'account_modules_checkout_key')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function accountModulesCheckoutByKey(string $moduleKey, Request $request): Response
    {
        return $this->accountModulesCtrl->checkoutModuleByKey($moduleKey, $request);
    }

    #[AdminRoute(path: '/account/modules/checkout/{moduleKey}/confirm', name: 'account_modules_checkout_confirm')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function accountModulesCheckoutConfirm(string $moduleKey, Request $request): Response
    {
        return $this->accountModulesCtrl->checkoutModuleByKey($moduleKey, $request, true);
    }

    #[AdminRoute(path: '/account/modules/change-plan', name: 'account_modules_change_plan')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function accountModulesChangePlan(Request $request): Response
    {
        return $this->accountModulesCtrl->changePlan($request);
    }

    #[AdminRoute(path: '/account/modules/change-plan/{planKey}', name: 'account_modules_change_plan_key')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function accountModulesChangePlanByKey(string $planKey): Response
    {
        return $this->accountModulesCtrl->changePlanByKey($planKey);
    }

    #[AdminRoute(path: '/account/modules/change-plan/checkout', name: 'account_modules_change_plan_checkout')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function accountModulesChangePlanCheckout(Request $request): Response
    {
        return $this->accountModulesCtrl->checkoutPlan($request);
    }

    #[AdminRoute(path: '/account/modules/change-plan/{planKey}/checkout', name: 'account_modules_change_plan_checkout_key')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function accountModulesChangePlanCheckoutByKey(string $planKey, Request $request): Response
    {
        return $this->accountModulesCtrl->checkoutPlanByKey($planKey, $request);
    }

    #[AdminRoute(path: '/account/modules/change-plan/{planKey}/confirm', name: 'account_modules_change_plan_confirm')]
    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function accountModulesChangePlanConfirm(string $planKey, Request $request): Response
    {
        return $this->accountModulesCtrl->checkoutPlanByKey($planKey, $request, true);
    }
}

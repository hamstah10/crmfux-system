<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\Core\ActivityLog;
use App\Entity\Core\Module;
use App\Entity\Core\SubscriptionPlan;
use App\Entity\Core\SystemLanguage;
use App\Entity\Core\Tenant;
use App\Entity\Core\TenantModule;
use App\Entity\Core\TenantSubscription;
use App\Entity\Core\User;
use App\Entity\PlatformBilling\PlatformInvoice;
use App\Entity\VehicleData\ServiceType;
use App\Entity\VehicleData\VehicleApiConnection;
use App\Controller\Admin\SuperAdmin\WebsiteLeadCrudController;
use App\Controller\Admin\SuperAdmin\WidgetConfigCrudController;
use App\Entity\CRM\Lead;
use App\Enum\LeadStatus;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;

#[AdminDashboard(routePath: '/superadmin', routeName: 'superadmin_')]
#[IsGranted('ROLE_SUPER_ADMIN')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PlatformAnalyticsController $platformAnalyticsCtrl,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly RequestStack $requestStack,
    ) {}

    public function index(): Response
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request !== null) {
            $legacyRouteName = (string) $request->query->get('routeName', '');
            $legacyMap = [
                'superadmin__translations' => 'superadmin__translations',
                'superadmin__translations_health' => 'superadmin__translations_health',
                'superadmin__demo_settings' => 'superadmin__demo_settings',
                'superadmin__platform_analytics' => 'superadmin__platform_analytics',
                'superadmin__catalog_overview' => 'superadmin__catalog_overview',
            ];
            if (isset($legacyMap[$legacyRouteName])) {
                return $this->redirectToRoute($legacyMap[$legacyRouteName], $request->query->all());
            }
        }

        $stats = [
            'tenants'     => $this->em->getRepository(Tenant::class)->count(['isActive' => true]),
            'users'       => $this->em->getRepository(User::class)->count(['isActive' => true]),
            'modules'     => $this->em->getRepository(Module::class)->count(['isActive' => true]),
            'plans'       => $this->em->getRepository(SubscriptionPlan::class)->count(['isActive' => true]),
            'active_subscriptions' => $this->em->getRepository(TenantSubscription::class)->count(['status' => 'active']),
            'trial_subscriptions' => $this->em->getRepository(TenantSubscription::class)->count(['status' => 'trial']),
            'past_due_subscriptions' => $this->em->getRepository(TenantSubscription::class)->count(['status' => 'past_due']),
            'open_platform_invoices' => $this->em->getRepository(PlatformInvoice::class)
                ->createQueryBuilder('i')
                ->select('COUNT(i.id)')
                ->where('i.paymentStatus = :status')
                ->setParameter('status', 'open')
                ->getQuery()
                ->getSingleScalarResult(),
            'overdue_platform_invoices' => $this->em->getRepository(PlatformInvoice::class)
                ->createQueryBuilder('i')
                ->select('COUNT(i.id)')
                ->where('i.status = :status')
                ->setParameter('status', 'overdue')
                ->getQuery()
                ->getSingleScalarResult(),
            'month_revenue' => (float) $this->em->getRepository(PlatformInvoice::class)
                ->createQueryBuilder('i')
                ->select('COALESCE(SUM(i.grossAmount), 0)')
                ->where('i.paymentStatus = :paid')
                ->andWhere('i.invoiceDate >= :start')
                ->setParameter('paid', 'paid')
                ->setParameter('start', new \DateTimeImmutable('first day of this month'))
                ->getQuery()
                ->getSingleScalarResult(),
            'mrr' => $this->calculateMrr(),
            'recent_logs' => $this->em->getRepository(ActivityLog::class)
                ->createQueryBuilder('l')
                ->orderBy('l.createdAt', 'DESC')
                ->setMaxResults(10)
                ->getQuery()
                ->getResult(),
            'new_website_leads_count' => $this->countWebsiteLeads(LeadStatus::New),
            'website_leads_7d'        => $this->countWebsiteLeadsLastDays(7),
            'recent_website_leads'    => $this->recentWebsiteLeads(8),
            'website_leads_list_url'  => $this->adminUrlGenerator
                ->setController(WebsiteLeadCrudController::class)
                ->setAction(Action::INDEX)
                ->generateUrl(),
        ];

        return $this->render('admin/superadmin/dashboard.html.twig', $stats);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('TuningFlow <span style="color:#e8472a">SuperAdmin</span>')
            ->setLocales(['de']);
    }

    public function configureAssets(): Assets
    {
        return Assets::new()
            ->addAssetMapperEntry('admin');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-home');
        yield MenuItem::section('Website-Anfragen');
        yield MenuItem::linkTo(WebsiteLeadCrudController::class, 'Website-Leads', 'fa fa-inbox');
        yield MenuItem::section('Mandanten');
        yield MenuItem::linkTo(TenantCrudController::class, 'Mandanten', 'fa fa-building');
        yield MenuItem::section('SaaS Abrechnung');
        yield MenuItem::linkTo(SubscriptionPlanCrudController::class, 'Pakete', 'fa fa-tags');
        yield MenuItem::linkTo(ModuleCrudController::class, 'Module & Preise', 'fa fa-cubes');
        yield MenuItem::linkTo(PlatformAddonCrudController::class, 'Add-ons', 'fa fa-plus-square');
        yield MenuItem::linkTo(TenantSubscriptionCrudController::class, 'Abos', 'fa fa-sync');
        yield MenuItem::linkTo(TenantModuleCrudController::class, 'Tenant-Module', 'fa fa-toggle-on');
        yield MenuItem::linkTo(PlatformInvoiceCrudController::class, 'SaaS-Rechnungen', 'fa fa-file-invoice-dollar');
        yield MenuItem::linkTo(PlatformPaymentCrudController::class, 'Zahlungen', 'fa fa-euro-sign');
        yield MenuItem::linkTo(PlatformBillingSettingsCrudController::class, 'Abrechnungseinstellungen', 'fa fa-cogs');
        yield MenuItem::section('System');
        yield MenuItem::linkTo(UserCrudController::class, 'Nutzer', 'fa fa-users');
        yield MenuItem::linkTo(SystemLanguageCrudController::class, 'Sprachen', 'fa fa-language');
        yield MenuItem::linkTo(TenantTextTemplateCrudController::class, 'Textvorlagen', 'fa fa-file-alt');
        yield MenuItem::linkToRoute('Übersetzungsdateien', 'fa fa-file-code', 'superadmin__translations');
        yield MenuItem::linkToRoute('Übersetzungs-Health', 'fa fa-stethoscope', 'superadmin__translations_health');
        yield MenuItem::linkToRoute('Demo', 'fa fa-flask', 'superadmin__demo_settings');
        yield MenuItem::section('Fahrzeugdaten-API');
        yield MenuItem::linkTo(VehicleApiConnectionCrudController::class, 'API-Verbindungen', 'fa fa-plug');
        yield MenuItem::linkTo(GlobalServiceTypeCrudController::class, 'Service-Typen global', 'fa fa-list');
        yield MenuItem::section('Website Widget');
        yield MenuItem::linkTo(WidgetConfigCrudController::class, 'Widget Configs', 'fa fa-code');
        yield MenuItem::section('Analytics');
        yield MenuItem::linkToRoute('Platform Analytics', 'fa fa-chart-line', 'superadmin__platform_analytics');
        yield MenuItem::linkToRoute('Katalog Uebersicht', 'fa fa-boxes', 'superadmin__catalog_overview');
        yield MenuItem::section('Logs');
        yield MenuItem::linkTo(SystemLogCrudController::class, 'Aktivitätslog', 'fa fa-list-alt');
        yield MenuItem::section('');
        yield MenuItem::linkToLogout('Abmelden', 'fa fa-sign-out');
    }

    #[AdminRoute(path: '/platform-analytics', name: 'platform_analytics')]
    public function platformAnalytics(Request $request): Response
    {
        if (!$request->query->has('routeName')) {
            return $this->redirect('/superadmin?routeName=superadmin__platform_analytics');
        }
        return $this->platformAnalyticsCtrl->__invoke();
    }

    private function countWebsiteLeads(LeadStatus $status): int
    {
        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(l.id)')
            ->from(Lead::class, 'l')
            ->where('l.tenant IS NULL')
            ->andWhere('l.status = :status')
            ->setParameter('status', $status)
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function countWebsiteLeadsLastDays(int $days): int
    {
        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(l.id)')
            ->from(Lead::class, 'l')
            ->where('l.tenant IS NULL')
            ->andWhere('l.createdAt >= :since')
            ->setParameter('since', new \DateTimeImmutable("-{$days} days"))
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function recentWebsiteLeads(int $limit): array
    {
        return $this->em->createQueryBuilder()
            ->select('l')
            ->from(Lead::class, 'l')
            ->where('l.tenant IS NULL')
            ->orderBy('l.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    private function calculateMrr(): float
    {
        $subscriptions = $this->em->getRepository(TenantSubscription::class)->findBy(['status' => 'active']);
        $mrr = 0.0;

        foreach ($subscriptions as $subscription) {
            $gross = (float) ($subscription->getPriceGross() ?? '0.00');
            if ($subscription->getBillingInterval() === 'yearly') {
                $gross = $gross / 12;
            }
            $mrr += $gross;
        }

        return round($mrr, 2);
    }
}

<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Billing\InvoiceIntegration;
use App\Entity\Core\ActivityLog;
use App\Entity\Core\Module;
use App\Entity\Core\TenantModule;
use App\Entity\Core\SubscriptionPlan;
use App\Entity\PlatformBilling\PlatformInvoice;
use App\Entity\PlatformBilling\PlatformAddon;
use App\Enum\InvoiceProvider;
use App\Service\PlatformBilling\AccountModuleOverviewService;
use App\Service\PlatformBilling\MockCheckoutService;
use App\Service\Tenant\TenantContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AccountModulesController extends AbstractController
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly AccountModuleOverviewService $overview,
        private readonly MockCheckoutService $checkout,
        private readonly EntityManagerInterface $em,
    ) {}

    #[IsGranted('ROLE_TENANT_USER')]
    public function index(): Response
    {
        $tenant   = $this->tenantContext->requireTenant();
        $data     = $this->overview->getOverviewForTenant($tenant);

        // Verfügbare Pakete (für Plan-Wechsel)
        $allPlans = $this->em->getRepository(SubscriptionPlan::class)->findBy(
            ['isActive' => true, 'isPublic' => true],
            ['sortOrder' => 'ASC']
        );

        // letzte SaaS-Rechnungen
        $invoices = $this->em->getRepository(PlatformInvoice::class)->createQueryBuilder('i')
            ->where('i.tenant = :t')
            ->orderBy('i.invoiceDate', 'DESC')
            ->setMaxResults(5)
            ->setParameter('t', $tenant)
            ->getQuery()->getResult();

        $this->logAction($tenant, 'account.modules_viewed');

        $planIncludedModules = [];
        if (($data['plan'] ?? null) instanceof SubscriptionPlan) {
            $keys = array_values(array_filter($data['plan']->getIncludedModuleKeys()));
            if ($keys !== []) {
                $planIncludedModules = $this->em->getRepository(Module::class)->createQueryBuilder('m')
                    ->where('m.key IN (:keys)')
                    ->setParameter('keys', $keys)
                    ->orderBy('m.sortOrder', 'ASC')
                    ->getQuery()
                    ->getResult();
            }
        }

        $availableAddons = $this->overview->getAvailableAddons($tenant);
        $bookedAddonKeys = [];
        $enabledTenantModules = $this->em->getRepository(TenantModule::class)->findBy([
            'tenant' => $tenant,
            'isEnabled' => true,
        ]);
        foreach ($enabledTenantModules as $tm) {
            if ($tm && $tm->getModule()) {
                $bookedAddonKeys[(string) $tm->getModule()->getKey()] = true;
            }
        }
        foreach (($data['tenantAddons'] ?? []) as $ta) {
            if ($ta && $ta->getAddon()) {
                $bookedAddonKeys[(string)$ta->getAddon()->getAddonKey()] = true;
            }
        }
        foreach (($data['paidAddons'] ?? []) as $tm) {
            if ($tm && $tm->getModule()) {
                $bookedAddonKeys[(string)$tm->getModule()->getKey()] = true;
            }
        }

        $lexofficeIntegration = $this->em->getRepository(InvoiceIntegration::class)->findOneBy([
            'tenant' => $tenant,
            'provider' => InvoiceProvider::Lexoffice,
        ]);
        $lexofficeBooked = $lexofficeIntegration instanceof InvoiceIntegration && $lexofficeIntegration->getStatus() === 'active';
        if ($lexofficeBooked) {
            $bookedAddonKeys['lexoffice_integration'] = true;
        }

        $availableAddons = array_values(array_filter($availableAddons, function (PlatformAddon $addon) use ($bookedAddonKeys): bool {
            return !isset($bookedAddonKeys[$addon->getAddonKey()]);
        }));

        return $this->render('admin/tenant/account/modules.html.twig', [
            'tenant'          => $tenant,
            'subscription'    => $data['subscription'],
            'plan'            => $data['plan'],
            'priceBreakdown'  => $data['priceBreakdown'],
            'includedModules' => $data['includedModules'],
            'paidAddons'      => $data['paidAddons'],
            'tenantAddons'    => $data['tenantAddons'],
            'available'       => $data['available'],
            'usage'           => $data['usage'],
            'allPlans'        => $allPlans,
            'invoices'        => $invoices,
            'planIncludedModules' => $planIncludedModules,
            'availableAddons' => $availableAddons,
            'lexofficeBooked' => $lexofficeBooked,
        ]);
    }

    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function upgrade(Request $request): Response
    {
        $moduleKey = (string) $request->query->get('moduleKey', '');
        return $this->upgradeModule($moduleKey);
    }

    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function upgradeModule(string $moduleKey): Response
    {
        $tenant = $this->tenantContext->requireTenant();
        $module = $this->em->getRepository(Module::class)->findOneBy(['key' => $moduleKey]);
        if ($module instanceof Module) {
            $checkoutData = $this->checkout->prepareModuleCheckout($tenant, $module);
            $this->logAction($tenant, 'account.upgrade_viewed', ['moduleKey' => $moduleKey]);

            return $this->render('admin/tenant/account/upgrade.html.twig', [
                'tenant' => $tenant,
                'module' => $module,
                'data' => $checkoutData,
                'mode' => 'module',
            ]);
        }

        $addon = $this->em->getRepository(PlatformAddon::class)->findOneBy(['addonKey' => $moduleKey, 'isActive' => true]);
        if (!$addon instanceof PlatformAddon) {
            throw $this->createNotFoundException('Modul/Add-on nicht gefunden.');
        }

        $checkoutData = $this->checkout->prepareAddonCheckout($tenant, $addon);
        $this->logAction($tenant, 'account.upgrade_viewed', ['addonKey' => $moduleKey]);

        return $this->render('admin/tenant/account/upgrade.html.twig', [
            'tenant' => $tenant,
            'addon' => $addon,
            'data' => $checkoutData,
            'mode' => 'addon',
        ]);
    }

    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function checkoutModule(Request $request): Response
    {
        $moduleKey = (string) $request->query->get('moduleKey', '');
        return $this->checkoutModuleByKey($moduleKey, $request, $request->isMethod('POST'));
    }

    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function checkoutModuleByKey(string $moduleKey, Request $request, bool $confirm = false): Response
    {
        $tenant = $this->tenantContext->requireTenant();
        $module = $this->em->getRepository(Module::class)->findOneBy(['key' => $moduleKey]);
        if ($module instanceof Module) {
            if ($confirm || $request->isMethod('POST')) {
                try {
                    $this->checkout->confirmModuleCheckout($tenant, $module, $this->getUser() instanceof \App\Entity\Core\User ? $this->getUser() : null);
                    $this->addFlash('success', 'Erweiterung wurde im Demo-Modus aktiviert. Es wurde keine echte Zahlung ausgelöst.');
                    return new RedirectResponse('/app?routeName=tenant_admin__account_modules');
                } catch (\Throwable $e) {
                    $this->addFlash('danger', $e->getMessage());
                }
            }

            $checkoutData = $this->checkout->prepareModuleCheckout($tenant, $module);
            $this->logAction($tenant, 'account.checkout_started', ['moduleKey' => $moduleKey]);

            return $this->render('admin/tenant/account/checkout.html.twig', [
                'tenant' => $tenant,
                'module' => $module,
                'data' => $checkoutData,
                'mode' => 'module',
            ]);
        }

        $addon = $this->em->getRepository(PlatformAddon::class)->findOneBy(['addonKey' => $moduleKey, 'isActive' => true]);
        if (!$addon instanceof PlatformAddon) {
            throw $this->createNotFoundException('Modul/Add-on nicht gefunden.');
        }

        if ($confirm || $request->isMethod('POST')) {
            try {
                $this->checkout->confirmAddonCheckout($tenant, $addon, $this->getUser() instanceof \App\Entity\Core\User ? $this->getUser() : null);
                $this->addFlash('success', 'Add-on wurde im Demo-Modus aktiviert. Es wurde keine echte Zahlung ausgelöst.');
                return new RedirectResponse('/app?routeName=tenant_admin__account_modules');
            } catch (\Throwable $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        $checkoutData = $this->checkout->prepareAddonCheckout($tenant, $addon);
        $this->logAction($tenant, 'account.checkout_started', ['addonKey' => $moduleKey]);

        return $this->render('admin/tenant/account/checkout.html.twig', [
            'tenant' => $tenant,
            'addon' => $addon,
            'data' => $checkoutData,
            'mode' => 'addon',
        ]);
    }

    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function changePlan(Request $request): Response
    {
        $planKey = (string) $request->query->get('planKey', '');
        return $this->changePlanByKey($planKey);
    }

    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function changePlanByKey(string $planKey): Response
    {
        $tenant = $this->tenantContext->requireTenant();
        $plan = $this->em->getRepository(SubscriptionPlan::class)->findOneBy(['key' => $planKey]);
        if (!$plan) {
            throw $this->createNotFoundException('Paket nicht gefunden.');
        }

        $checkoutData = $this->checkout->preparePlanCheckout($tenant, $plan);
        $this->logAction($tenant, 'account.plan_change_viewed', ['planKey' => $planKey]);

        return $this->render('admin/tenant/account/change_plan.html.twig', [
            'tenant' => $tenant,
            'plan' => $plan,
            'data' => $checkoutData,
        ]);
    }

    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function checkoutPlan(Request $request): Response
    {
        $planKey = (string) $request->query->get('planKey', '');
        return $this->checkoutPlanByKey($planKey, $request, $request->isMethod('POST'));
    }

    #[IsGranted('ROLE_TENANT_ADMIN')]
    public function checkoutPlanByKey(string $planKey, Request $request, bool $confirm = false): Response
    {
        $tenant = $this->tenantContext->requireTenant();
        $plan = $this->em->getRepository(SubscriptionPlan::class)->findOneBy(['key' => $planKey]);
        if (!$plan) {
            throw $this->createNotFoundException('Paket nicht gefunden.');
        }

        if ($confirm || $request->isMethod('POST')) {
            try {
                $this->checkout->confirmPlanCheckout($tenant, $plan, $this->getUser() instanceof \App\Entity\Core\User ? $this->getUser() : null);
                $this->addFlash('success', 'Paketwechsel wurde im Demo-Modus durchgeführt. Es wurde keine echte Zahlung ausgelöst.');
                return new RedirectResponse('/app?routeName=tenant_admin__account_modules');
            } catch (\Throwable $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        $checkoutData = $this->checkout->preparePlanCheckout($tenant, $plan);

        return $this->render('admin/tenant/account/checkout.html.twig', [
            'tenant' => $tenant,
            'plan' => $plan,
            'data' => $checkoutData,
            'mode' => 'plan',
        ]);
    }

    private function logAction(\App\Entity\Core\Tenant $tenant, string $action, array $context = []): void
    {
        $log = (new ActivityLog())
            ->setTenant($tenant)
            ->setAction($action)
            ->setContext($context);

        $user = $this->getUser();
        if ($user instanceof \App\Entity\Core\User) {
            $log->setUser($user);
        }

        $this->em->persist($log);
        $this->em->flush();
    }
}

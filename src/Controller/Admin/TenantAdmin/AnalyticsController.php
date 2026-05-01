<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Service\Tenant\TenantContext;
use App\Service\Tenant\TenantModuleChecker;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_TENANT_USER')]
class AnalyticsController extends AbstractController
{
    public function __invoke(
        TenantContext $tenantContext,
        TenantModuleChecker $moduleChecker,
    ): Response {
        $tenant = $tenantContext->requireTenant();

        if (!$moduleChecker->hasModule($tenant, 'analytics')) {
            return $this->render('admin/tenant/analytics/no_module.html.twig', [
                'tenant' => $tenant,
            ]);
        }

        return $this->render('admin/tenant/analytics/index.html.twig', [
            'tenant' => $tenant,
        ]);
    }
}

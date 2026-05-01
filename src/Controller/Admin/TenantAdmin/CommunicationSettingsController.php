<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Service\Tenant\TenantContext;
use App\Service\Tenant\TenantModuleChecker;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_TENANT_ADMIN')]
class CommunicationSettingsController extends AbstractController
{
    public function __invoke(
        Request $request,
        TenantContext $tenantContext,
        TenantModuleChecker $moduleChecker,
        EntityManagerInterface $em,
    ): Response {
        $tenant       = $tenantContext->requireTenant();
        $moduleActive = $moduleChecker->hasModule($tenant, 'communication');

        return $this->render('admin/tenant/settings/communication.html.twig', [
            'tenant'       => $tenant,
            'moduleActive' => $moduleActive,
        ]);
    }
}

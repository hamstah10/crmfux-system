<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Service\Tenant\TenantContext;
use App\Service\Tenant\TenantModuleChecker;
use App\Service\Widget\WidgetConfigService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_TENANT_ADMIN')]
class WidgetSettingsController extends AbstractController
{
    public function __invoke(
        Request $request,
        TenantContext $tenantContext,
        TenantModuleChecker $moduleChecker,
        WidgetConfigService $configService,
        EntityManagerInterface $em,
    ): Response {
        $tenant = $tenantContext->requireTenant();
        $moduleActive = $moduleChecker->hasModule($tenant, 'website_widget');

        $config = $configService->getOrCreateConfigForTenant($tenant);

        if ($request->isMethod('POST') && $moduleActive) {
            $config->setIsActive($request->request->getBoolean('isActive'));
            $config->setTitle((string)($request->request->get('title') ?: 'Chiptuning Konfigurator'));
            $config->setSubtitle($request->request->get('subtitle') ?: null);
            $config->setButtonText((string)($request->request->get('buttonText') ?: 'Anfrage senden'));
            $config->setSuccessTitle($request->request->get('successTitle') ?: null);
            $config->setSuccessMessage($request->request->get('successMessage') ?: null);
            $config->setPrimaryColor($request->request->get('primaryColor') ?: null);
            $config->setBackgroundColor($request->request->get('backgroundColor') ?: null);
            $config->setTextColor($request->request->get('textColor') ?: null);
            $config->setLayoutVariant((string)($request->request->get('layoutVariant') ?: 'default'));

            $domains = array_values(array_filter(
                array_map('trim', explode("\n", (string)$request->request->get('allowedDomains', '')))
            ));
            $config->setAllowedDomains(empty($domains) ? null : $domains);

            $config->setCollectPhone($request->request->getBoolean('collectPhone'));
            $config->setCollectEmail($request->request->getBoolean('collectEmail'));
            $config->setCollectVin($request->request->getBoolean('collectVin'));
            $config->setCollectLicensePlate($request->request->getBoolean('collectLicensePlate'));
            $config->setCollectMileage($request->request->getBoolean('collectMileage'));
            $config->setRequirePhone($request->request->getBoolean('requirePhone'));
            $config->setRequireEmail($request->request->getBoolean('requireEmail'));
            $config->setRequirePrivacyConsent($request->request->getBoolean('requirePrivacyConsent'));
            $config->setPrivacyText($request->request->get('privacyText') ?: null);
            $config->setPrivacyUrl($request->request->get('privacyUrl') ?: null);
            $config->setRedirectUrl($request->request->get('redirectUrl') ?: null);
            $config->setTrackingEnabled($request->request->getBoolean('trackingEnabled'));
            $config->setCustomCss($request->request->get('customCss') ?: null);

            $em->flush();
            $this->addFlash('success', 'Widget-Einstellungen gespeichert.');
            return $this->redirectToRoute('tenant_admin__widget_settings');
        }

        return $this->render('admin/tenant/settings/widget.html.twig', [
            'config'       => $config,
            'moduleActive' => $moduleActive,
            'tenantSlug'   => $tenant->getSlug(),
        ]);
    }
}

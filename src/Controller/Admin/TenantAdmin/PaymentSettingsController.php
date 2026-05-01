<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Billing\PaymentProviderConnection;
use App\Service\Billing\PaymentService;
use App\Service\Tenant\TenantContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_TENANT_ADMIN')]
class PaymentSettingsController extends AbstractController
{
    public function __invoke(
        Request $request,
        TenantContext $tenantContext,
        PaymentService $paymentService,
        EntityManagerInterface $em,
    ): Response {
        $tenant = $tenantContext->requireTenant();

        $manual      = $paymentService->getOrCreateProviderConnection($tenant, PaymentProviderConnection::PROVIDER_MANUAL);
        $stripe      = $paymentService->getOrCreateProviderConnection($tenant, PaymentProviderConnection::PROVIDER_STRIPE);
        $paypal      = $paymentService->getOrCreateProviderConnection($tenant, PaymentProviderConnection::PROVIDER_PAYPAL);

        if ($request->isMethod('POST')) {
            $section = $request->request->get('section');

            if ($section === 'manual') {
                $manual->setBankDetails($request->request->get('bankDetails'));
                $manual->setIsActive((bool) $request->request->get('manualActive'));
                $em->persist($manual);
            }

            if ($section === 'stripe') {
                $creds = $stripe->getCredentialsJson() ?? [];
                $creds['publishable_key'] = $request->request->get('stripePublishableKey', '');
                $creds['secret_key']      = $request->request->get('stripeSecretKey', '');
                $stripe->setCredentialsJson($creds);
                $stripe->setWebhookSecret($request->request->get('stripeWebhookSecret'));
                $stripe->setIsActive((bool) $request->request->get('stripeActive'));
                $em->persist($stripe);
            }

            if ($section === 'paypal') {
                $creds = $paypal->getCredentialsJson() ?? [];
                $creds['client_id']     = $request->request->get('paypalClientId', '');
                $creds['client_secret'] = $request->request->get('paypalClientSecret', '');
                $creds['sandbox']       = (bool) $request->request->get('paypalSandbox');
                $paypal->setCredentialsJson($creds);
                $paypal->setIsActive((bool) $request->request->get('paypalActive'));
                $em->persist($paypal);
            }

            $em->flush();
            $this->addFlash('success', 'Zahlungseinstellungen gespeichert.');

            return $this->redirectToRoute('tenant_admin__payment_settings');
        }

        return $this->render('admin/tenant/settings/payment.html.twig', [
            'tenant' => $tenant,
            'manual' => $manual,
            'stripe' => $stripe,
            'paypal' => $paypal,
        ]);
    }
}

<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Billing\InvoiceIntegration;
use App\Entity\Core\Module;
use App\Entity\Core\TenantModule;
use App\Entity\CRM\Customer;
use App\Enum\InvoiceProvider;
use App\Enum\TenantModuleSource;
use App\Service\Billing\LexofficeApiClient;
use App\Service\Tenant\TenantContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_TENANT_ADMIN')]
class LexofficeSettingsController extends AbstractController
{
    public function __invoke(
        Request $request,
        TenantContext $tenantContext,
        LexofficeApiClient $apiClient,
        EntityManagerInterface $em,
    ): Response {
        $tenant = $tenantContext->requireTenant();

        $integration = $em->getRepository(InvoiceIntegration::class)->findOneBy([
            'tenant' => $tenant,
            'provider' => InvoiceProvider::Lexoffice,
        ]);

        if (!$integration instanceof InvoiceIntegration) {
            $integration = new InvoiceIntegration();
            $integration->setTenant($tenant);
            $integration->setProvider(InvoiceProvider::Lexoffice);
            $integration->setStatus('inactive');
            $em->persist($integration);
            $em->flush();
        }

        if ($request->isMethod('POST')) {
            $apiKey = trim((string) $request->request->get('apiKey', ''));
            $active = $request->request->getBoolean('isActive');
            $testConnection = $request->request->getBoolean('testConnection');

            if ($apiKey !== '') {
                $integration->setEncryptedCredentials(json_encode(['apiKey' => $apiKey], JSON_THROW_ON_ERROR));
            }

            $integration->setStatus($active ? 'active' : 'inactive');
            $integration->setSettingsJson([
                'syncContacts' => true,
                'syncInvoices' => true,
            ]);

            $lexofficeModule = $em->getRepository(Module::class)->findOneBy(['key' => 'lexoffice_integration']);
            if ($lexofficeModule instanceof Module) {
                $tenantModule = $em->getRepository(TenantModule::class)->findOneBy([
                    'tenant' => $tenant,
                    'module' => $lexofficeModule,
                ]);

                if (!$tenantModule instanceof TenantModule) {
                    $tenantModule = (new TenantModule())
                        ->setTenant($tenant)
                        ->setModule($lexofficeModule);
                    $em->persist($tenantModule);
                }

                $tenantModule
                    ->setIsEnabled($active)
                    ->setSource(TenantModuleSource::Addon)
                    ->setIsPaidAddon(true)
                    ->setIsIncludedInPlan(false)
                    ->setMonthlyPriceNet($lexofficeModule->getMonthlyPriceNet())
                    ->setYearlyPriceNet($lexofficeModule->getYearlyPriceNet())
                    ->setSetupFeeNet($lexofficeModule->getSetupFeeNet())
                    ->setCurrency($lexofficeModule->getCurrency());
            }

            if ($testConnection) {
                $credentials = json_decode((string) $integration->getEncryptedCredentials(), true);
                $key = is_array($credentials) ? trim((string) ($credentials['apiKey'] ?? '')) : '';

                if ($key === '') {
                    $integration->setLastErrorAt(new \DateTimeImmutable());
                    $integration->setLastErrorMessage('Kein API-Key gesetzt.');
                    $this->addFlash('danger', 'Kein API-Key gesetzt.');
                } else {
                    $result = $apiClient->request('GET', '/v1/profile', $key);
                    if (($result['ok'] ?? false) === true) {
                        $integration->setLastSuccessAt(new \DateTimeImmutable());
                        $integration->setLastErrorAt(null);
                        $integration->setLastErrorMessage(null);
                        $this->addFlash('success', 'Lexoffice-Verbindung erfolgreich getestet.');
                    } else {
                        $integration->setLastErrorAt(new \DateTimeImmutable());
                        $integration->setLastErrorMessage('Verbindungstest fehlgeschlagen.');
                        $this->addFlash('danger', 'Lexoffice-Verbindungstest fehlgeschlagen.');
                    }
                }
            }

            $em->flush();
            $this->addFlash('success', 'Lexoffice-Einstellungen gespeichert.');

            return $this->redirectToRoute('tenant_admin__lexoffice_settings');
        }

        $maskedKey = '';
        $credentials = json_decode((string) $integration->getEncryptedCredentials(), true);
        if (is_array($credentials) && !empty($credentials['apiKey'])) {
            $raw = (string) $credentials['apiKey'];
            $maskedKey = strlen($raw) <= 8 ? '********' : substr($raw, 0, 4) . str_repeat('*', max(0, strlen($raw) - 8)) . substr($raw, -4);
        }

        $customers = $em->getRepository(Customer::class)->findBy(['tenant' => $tenant]);
        $customerTotal = count($customers);
        $customerSynced = 0;
        foreach ($customers as $customer) {
            if (!$customer instanceof Customer) {
                continue;
            }
            $tags = $customer->getTags();
            if (!is_array($tags)) {
                continue;
            }
            $contactId = $tags['_integration']['lexoffice']['contactId'] ?? null;
            if (is_string($contactId) && trim($contactId) !== '') {
                $customerSynced++;
            }
        }

        return $this->render('admin/tenant/settings/lexoffice.html.twig', [
            'integration' => $integration,
            'maskedApiKey' => $maskedKey,
            'customerTotal' => $customerTotal,
            'customerSynced' => $customerSynced,
        ]);
    }
}

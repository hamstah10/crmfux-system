<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\VehicleData\VehicleApiConnection;
use App\Service\Tenant\TenantContext;
use App\Service\Tenant\TenantModuleChecker;
use App\Service\VehicleData\VehicleApiClient;
use App\Service\VehicleData\VehicleApiCryptoService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_TENANT_ADMIN')]
class VehicleApiSettingsController extends AbstractController
{
    public function __invoke(
        Request $request,
        TenantContext $tenantContext,
        TenantModuleChecker $moduleChecker,
        VehicleApiCryptoService $cryptoService,
        VehicleApiClient $apiClient,
        EntityManagerInterface $em,
    ): Response {
        $tenant = $tenantContext->requireTenant();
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
}

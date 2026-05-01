<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Service\Demo\DemoModeService;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class DemoSettingsController extends AbstractController
{
    public function __construct(
        private readonly DemoModeService $demoModeService,
    ) {
    }

    #[AdminRoute(path: '/demo', name: 'demo_settings')]
    public function __invoke(Request $request): Response
    {
        $config = $this->demoModeService->getConfig();
        $quickPicks = $this->demoModeService->getVehicleApiQuickPicks();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('superadmin_demo_settings', (string)$request->request->get('_token'))) {
                $this->addFlash('danger', 'Ungültiges CSRF-Token. Bitte Seite neu laden.');
                return $this->redirect('/superadmin?routeName=superadmin__demo_settings');
            }

            $enabled = (bool)$request->request->get('vehicle_api_quick_pick');
            $rawJson = trim((string)$request->request->get('vehicle_api_quick_picks_json', ''));

            $parsedPicks = [];
            if ($rawJson !== '') {
                $decoded = json_decode($rawJson, true);
                if (!is_array($decoded)) {
                    $this->addFlash('danger', 'JSON für Quick-Picks ist ungültig. Änderungen wurden nicht gespeichert.');
                    return $this->render('admin/superadmin/demo_settings.html.twig', [
                        'config' => $config,
                        'quickPicks' => $quickPicks,
                        'quickPicksJson' => $rawJson,
                    ]);
                }
                $parsedPicks = $decoded;
            }

            $this->demoModeService->save([
                'modes' => [
                    'vehicle_api_quick_pick' => $enabled,
                ],
                'vehicleApiQuickPicks' => $parsedPicks,
            ]);

            $this->addFlash('success', 'Demo-Einstellungen gespeichert.');
            return $this->redirect('/superadmin?routeName=superadmin__demo_settings');
        }

        return $this->render('admin/superadmin/demo_settings.html.twig', [
            'config' => $config,
            'quickPicks' => $quickPicks,
            'quickPicksJson' => json_encode($quickPicks, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        ]);
    }
}

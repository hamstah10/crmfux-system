<?php

namespace App\Controller\Frontend;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_TENANT_USER')]
class PortalController extends AbstractController
{
    #[Route('/portal', name: 'portal_index')]
    #[Route('/portal/{reactPath}', name: 'portal_app', requirements: ['reactPath' => '.+'])]
    public function index(): Response
    {
        $indexFile = $this->getParameter('kernel.project_dir') . '/public/portal/index.html';

        if (!file_exists($indexFile)) {
            return new Response(
                '<h1>Portal nicht gebaut</h1><p>Führe aus: <code>cd templates/frontend/fux-kern-verbindung && npm run build</code></p>',
                503,
                ['Content-Type' => 'text/html']
            );
        }

        return new Response(
            file_get_contents($indexFile),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }
}

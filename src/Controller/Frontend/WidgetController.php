<?php

namespace App\Controller\Frontend;

use App\Repository\TenantRepository;
use App\Service\Widget\WidgetConfigService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class WidgetController extends AbstractController
{
    public function __construct(
        private readonly TenantRepository $tenantRepo,
        private readonly WidgetConfigService $configService,
    ) {}

    #[Route('/widget/{tenantSlug}', name: 'widget_embed', requirements: ['tenantSlug' => '[a-z0-9\-]+'])]
    public function embed(string $tenantSlug, Request $request): Response
    {
        $tenant = $this->tenantRepo->findActiveBySlug($tenantSlug);
        if (!$tenant) {
            return new Response('<p style="font-family:sans-serif;padding:20px;color:#666">Widget nicht gefunden.</p>', 404);
        }

        $config = $this->configService->getActiveConfigForTenant($tenant);
        if (!$config) {
            return new Response('<p style="font-family:sans-serif;padding:20px;color:#666">Widget ist nicht aktiv.</p>', 403);
        }

        $origin = $request->headers->get('Origin') ?? $request->headers->get('Referer');

        // Only enforce domain check when embedded (Origin is set and differs from self)
        $selfOrigin = $request->getSchemeAndHttpHost();
        if ($origin && !str_starts_with($origin, $selfOrigin)) {
            if (!$this->configService->isDomainAllowed($config, $origin)) {
                return new Response('<p style="font-family:sans-serif;padding:20px;color:#c00">Widget ist für diese Domain nicht freigeschaltet.</p>', 403);
            }
        }

        return $this->render('frontend/widget_embed.html.twig', [
            'tenantSlug' => $tenantSlug,
            'config'     => $config,
            'tenant'     => $tenant,
        ]);
    }

    #[Route('/widget/{tenantSlug}/embed.js', name: 'widget_embed_js', requirements: ['tenantSlug' => '[a-z0-9\-]+'])]
    public function embedJs(string $tenantSlug, Request $request): Response
    {
        $tenant = $this->tenantRepo->findActiveBySlug($tenantSlug);
        $available = $tenant !== null && $this->configService->getActiveConfigForTenant($tenant) !== null;

        $baseUrl    = $request->getSchemeAndHttpHost();
        $widgetUrl  = $baseUrl . '/widget/' . urlencode($tenantSlug);

        $js = <<<JS
(function() {
    var containerId = 'tuningflow-widget';
    var el = document.getElementById(containerId);
    if (!el) { el = document.body; }
    if (!el) return;

    var requestedLocale = el.getAttribute('data-locale') || document.documentElement.lang || '';
    requestedLocale = (requestedLocale || '').toLowerCase().replace('_', '-');
    if (requestedLocale.indexOf('-') > -1) {
        requestedLocale = requestedLocale.split('-')[0];
    }

    var iframe = document.createElement('iframe');
    iframe.src = requestedLocale ? ('{$widgetUrl}?locale=' + encodeURIComponent(requestedLocale)) : '{$widgetUrl}';
    iframe.style.width = '100%';
    iframe.style.border = 'none';
    iframe.style.minHeight = '700px';
    iframe.style.display = 'block';
    iframe.setAttribute('loading', 'lazy');
    iframe.setAttribute('title', 'Chiptuning Konfigurator');
    iframe.setAttribute('allowtransparency', 'true');

    // Auto-resize via postMessage
    window.addEventListener('message', function(e) {
        if (e.data && e.data.type === 'tuningflow-resize') {
            iframe.style.height = e.data.height + 'px';
        }
    });

    el.appendChild(iframe);
})();
JS;

        if (!$available) {
            $js = '// TuningFlow Widget: not available for tenant "' . addslashes($tenantSlug) . '"';
        }

        return new Response($js, 200, [
            'Content-Type'  => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}

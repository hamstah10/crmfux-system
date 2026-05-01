<?php

namespace App\Controller\Api;

use App\Service\CRM\WebsiteLeadService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/leads')]
class WebsiteLeadController extends AbstractController
{
    /** Exact origins */
    private const ALLOWED_EXACT = [
        'https://crmfux.intelligent-automotive.de',
        'http://localhost:5173',
        'http://localhost:3000',
    ];

    /** Wildcard suffix patterns — origin must end with one of these */
    private const ALLOWED_SUFFIXES = [
        '.lovableproject.com',
        '.lovable.app',
    ];

    public function __construct(
        private readonly WebsiteLeadService $leadService,
    ) {}

    #[Route('/submit', name: 'api_website_lead_submit', methods: ['POST', 'OPTIONS'])]
    public function submit(Request $request): JsonResponse
    {
        $origin = $request->headers->get('Origin', '');
        $corsHeaders = $this->buildCorsHeaders($origin);

        // Preflight
        if ($request->isMethod('OPTIONS')) {
            return new JsonResponse(null, 204, $corsHeaders);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['success' => false, 'message' => 'Ungültige Anfrage.'], 400, $corsHeaders);
        }

        // Honeypot
        if (!empty($data['website'])) {
            return $this->json(['success' => true, 'message' => 'Anfrage wurde verarbeitet.'], 200, $corsHeaders);
        }

        // Min submit time
        $formTime = (int)($data['_formTime'] ?? 0);
        if ($formTime > 0 && (time() - $formTime) < 3) {
            return $this->json(['success' => false, 'message' => 'Bitte warten Sie einen Moment.'], 429, $corsHeaders);
        }

        // Rate limit
        if ($this->leadService->isRateLimited($request)) {
            return $this->json([
                'success' => false,
                'message' => 'Zu viele Anfragen. Bitte versuche es später erneut.',
            ], 429, $corsHeaders);
        }

        try {
            $lead = $this->leadService->createFromWebsiteSubmission($data, $request);

            return $this->json([
                'success' => true,
                'leadId'  => (string)$lead->getId(),
                'message' => 'Deine Anfrage wurde erfolgreich gesendet.',
            ], 201, $corsHeaders);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['success' => false, 'message' => $e->getMessage()], 422, $corsHeaders);
        } catch (\Throwable) {
            return $this->json([
                'success' => false,
                'message' => 'Die Anfrage konnte nicht gesendet werden. Bitte versuche es erneut.',
            ], 500, $corsHeaders);
        }
    }

    private function isOriginAllowed(string $origin): bool
    {
        if (in_array($origin, self::ALLOWED_EXACT, true)) {
            return true;
        }

        foreach (self::ALLOWED_SUFFIXES as $suffix) {
            if (str_ends_with($origin, $suffix)) {
                // Only accept https:// for wildcard patterns
                if (str_starts_with($origin, 'https://')) {
                    return true;
                }
            }
        }

        return false;
    }

    private function buildCorsHeaders(string $origin): array
    {
        $allowedOrigin = $this->isOriginAllowed($origin)
            ? $origin
            : self::ALLOWED_EXACT[0];

        return [
            'Access-Control-Allow-Origin'  => $allowedOrigin,
            'Access-Control-Allow-Methods' => 'POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type',
            'Access-Control-Max-Age'       => '86400',
        ];
    }
}

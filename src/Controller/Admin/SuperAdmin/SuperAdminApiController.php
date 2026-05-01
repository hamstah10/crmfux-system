<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\Core\TenantSubscription;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/superadmin/api')]
#[IsGranted('ROLE_SUPER_ADMIN')]
class SuperAdminApiController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    #[Route('/subscription/{id}/pricing', name: 'superadmin_api_subscription_pricing', methods: ['GET'])]
    public function subscriptionPricing(int $id): JsonResponse
    {
        $sub = $this->em->find(TenantSubscription::class, $id);

        if (!$sub instanceof TenantSubscription) {
            return $this->json(['error' => 'Not found'], 404);
        }

        $plan    = $sub->getPlan();
        $net     = (float) ($sub->getPriceNet()  ?? $plan?->getMonthlyPriceNet()  ?? '0.00');
        $taxRate = (float) $sub->getTaxRate();
        $tax     = round($net * $taxRate / 100, 2);
        $gross   = (float) ($sub->getPriceGross() ?? number_format($net + $tax, 2, '.', ''));

        return $this->json([
            'priceNet'   => number_format($net,   2, '.', ''),
            'taxAmount'  => number_format($tax,   2, '.', ''),
            'priceGross' => number_format($gross, 2, '.', ''),
            'taxRate'    => number_format($taxRate, 2, '.', ''),
            'currency'   => $sub->getCurrency(),
            'planName'   => $plan?->getName() ?? '',
            'tenant'     => $sub->getTenant()?->getName() ?? '',
        ]);
    }
}

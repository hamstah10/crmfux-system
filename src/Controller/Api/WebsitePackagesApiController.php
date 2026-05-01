<?php

namespace App\Controller\Api;

use App\Entity\Core\Module;
use App\Entity\Core\SubscriptionPlan;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/website')]
class WebsitePackagesApiController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    #[Route('/packages', name: 'api_website_packages', methods: ['GET'])]
    public function packages(): JsonResponse
    {
        $plans = $this->em->getRepository(SubscriptionPlan::class)->findBy(
            ['isActive' => true, 'isPublic' => true],
            ['sortOrder' => 'ASC']
        );

        $moduleMap = $this->buildPublicModuleMap();

        $data = [];
        foreach ($plans as $plan) {
            $includedKeys = $plan->getIncludedModuleKeys();
            $includedModules = [];

            foreach ($includedKeys as $key) {
                if (isset($moduleMap[$key])) {
                    $includedModules[] = $moduleMap[$key];
                }
            }

            $data[] = [
                'id' => $plan->getId(),
                'key' => $plan->getKey(),
                'name' => $plan->getName(),
                'description' => $plan->getDescription(),
                'badge' => $plan->getBadge(),
                'isPopular' => $plan->isPopular(),
                'isCustom' => $plan->isCustom(),
                'price' => [
                    'monthlyNet' => $plan->getMonthlyPriceNet(),
                    'yearlyNet' => $plan->getYearlyPriceNet(),
                    'setupFeeNet' => $plan->getSetupFeeNet(),
                    'taxRate' => $plan->getTaxRate(),
                    'currency' => $plan->getCurrency(),
                ],
                'limits' => $plan->getLimitsJson() ?? [],
                'includedModuleKeys' => $includedKeys,
                'includedModules' => $includedModules,
                'sortOrder' => $plan->getSortOrder(),
            ];
        }

        return $this->json([
            'items' => $data,
            'count' => count($data),
        ]);
    }

    #[Route('/modules', name: 'api_website_modules', methods: ['GET'])]
    public function modules(): JsonResponse
    {
        $modules = $this->em->getRepository(Module::class)->findBy(
            ['isActive' => true, 'isPublic' => true, 'isBookable' => true],
            ['sortOrder' => 'ASC']
        );

        $data = array_map(fn (Module $m): array => $this->serializeModule($m), $modules);

        return $this->json([
            'items' => $data,
            'count' => count($data),
        ]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function buildPublicModuleMap(): array
    {
        $modules = $this->em->getRepository(Module::class)->findBy(
            ['isActive' => true, 'isPublic' => true],
            ['sortOrder' => 'ASC']
        );

        $map = [];
        foreach ($modules as $module) {
            $map[$module->getKey()] = $this->serializeModule($module);
        }

        return $map;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeModule(Module $module): array
    {
        return [
            'id' => $module->getId(),
            'key' => $module->getKey(),
            'name' => $module->getName(),
            'shortDescription' => $module->getShortDescription(),
            'description' => $module->getDescription(),
            'category' => $module->getCategory()?->value,
            'icon' => $module->getIcon(),
            'color' => $module->getColor(),
            'isCore' => $module->isCore(),
            'isAddon' => $module->isAddon(),
            'isBookable' => $module->isBookable(),
            'isComingSoon' => $module->isComingSoon(),
            'isBeta' => $module->isBeta(),
            'requiresModuleKeys' => $module->getRequiresModuleKeys() ?? [],
            'conflictsWithModuleKeys' => $module->getConflictsWithModuleKeys() ?? [],
            'price' => [
                'monthlyNet' => $module->getMonthlyPriceNet(),
                'yearlyNet' => $module->getYearlyPriceNet(),
                'setupFeeNet' => $module->getSetupFeeNet(),
                'taxRate' => $module->getTaxRate(),
                'currency' => $module->getCurrency(),
            ],
            'sortOrder' => $module->getSortOrder(),
        ];
    }
}

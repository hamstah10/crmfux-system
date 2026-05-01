<?php

namespace App\Service\Tenant;

use App\Entity\Core\Tenant;
use App\Entity\Core\TenantModule;
use Doctrine\ORM\EntityManagerInterface;

class TenantModuleChecker
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function hasModule(Tenant $tenant, string $moduleKey): bool
    {
        $modules = $this->em->getRepository(TenantModule::class)->findBy([
            'tenant' => $tenant,
            'isEnabled' => true,
        ]);

        foreach ($modules as $module) {
            if ($module->getModule()?->getKey() === $moduleKey) {
                return true;
            }
        }

        return false;
    }
}

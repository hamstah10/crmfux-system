<?php

namespace App\Service\Tenant;

use App\Entity\Core\Tenant;
use App\Entity\Core\User;
use Symfony\Bundle\SecurityBundle\Security;

class TenantContext
{
    public function __construct(
        private readonly Security $security
    ) {}

    public function getCurrentTenant(): ?Tenant
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return null;
        }
        return $user->getTenant();
    }

    public function requireTenant(): Tenant
    {
        $tenant = $this->getCurrentTenant();
        if ($tenant === null) {
            throw new \LogicException('No tenant assigned to current user.');
        }
        return $tenant;
    }
}

<?php

namespace App\EventSubscriber;

use App\Entity\Core\TenantModule;
use App\Entity\Core\User;
use App\Service\Tenant\TenantContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;

class ModuleAccessSubscriber implements EventSubscriberInterface
{
    /** route prefix => required module key */
    private const MODULE_ROUTES = [
        '/app/invoice'    => 'billing',
        '/app/vehicle-api'=> 'vehicle_api',
        '/app/vehicle-data' => 'vehicle_api',
        '/api/vehicle-data' => 'vehicle_api',
        '/app/widget'     => 'website_widget',
        '/app/payment'    => 'payments',
        '/app/communication' => 'communication',
        '/app/catalog' => 'catalog',
    ];

    public function __construct(
        private readonly Security $security,
        private readonly TenantContext $tenantContext,
        private readonly EntityManagerInterface $em,
        private readonly RouterInterface $router,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onKernelRequest', 10]];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return;
        }

        // Superadmin bypasses module checks
        if ($this->security->isGranted('ROLE_SUPER_ADMIN')) {
            return;
        }

        $path = $event->getRequest()->getPathInfo();
        $requiredModule = null;

        foreach (self::MODULE_ROUTES as $prefix => $moduleKey) {
            if (str_starts_with($path, $prefix)) {
                $requiredModule = $moduleKey;
                break;
            }
        }

        if ($requiredModule === null) {
            return;
        }

        $tenant = $this->tenantContext->getCurrentTenant();
        if ($tenant === null) {
            return;
        }

        $active = $this->em->getRepository(TenantModule::class)->findOneBy([
            'tenant'    => $tenant,
            'isEnabled' => true,
        ]);

        $hasModule = false;
        $modules = $this->em->getRepository(TenantModule::class)->findBy([
            'tenant'    => $tenant,
            'isEnabled' => true,
        ]);

        foreach ($modules as $tm) {
            if ($tm->getModule()?->getKey() === $requiredModule) {
                $hasModule = true;
                break;
            }
        }

        if (!$hasModule) {
            $event->setResponse(new RedirectResponse(
                $this->router->generate('tenant_admin_') . '?module_required=' . $requiredModule
            ));
        }
    }
}

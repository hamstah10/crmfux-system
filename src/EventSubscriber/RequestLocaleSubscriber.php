<?php

namespace App\EventSubscriber;

use App\Entity\Core\User;
use App\Service\I18n\LocaleResolverService;
use App\Service\Tenant\TenantContext;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\LocaleAwareInterface;

class RequestLocaleSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly TenantContext $tenantContext,
        private readonly LocaleResolverService $localeResolver,
        private readonly LocaleAwareInterface $translator,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 20],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $user = $this->security->getUser();
        $tenant = $this->tenantContext->getCurrentTenant();

        $locale = $this->localeResolver->resolveRequestLocale(
            $request,
            $user instanceof User ? $user : null,
            $tenant
        );

        if ($locale !== '') {
            $request->setLocale($locale);
            $this->translator->setLocale($locale);
        }
    }
}


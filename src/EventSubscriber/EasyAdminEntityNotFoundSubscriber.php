<?php

namespace App\EventSubscriber;

use EasyCorp\Bundle\EasyAdminBundle\Exception\EntityNotFoundException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;

class EasyAdminEntityNotFoundSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly RouterInterface $router) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => 'onKernelException',
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof EntityNotFoundException) {
            return;
        }

        $request = $event->getRequest();
        $session = $request->hasSession() ? $request->getSession() : null;
        if ($session !== null) {
            $session->getFlashBag()->add('warning', 'Der angefragte Datensatz existiert nicht mehr. Die Ansicht wurde aktualisiert.');
        }

        $targetRoute = str_starts_with($request->getPathInfo(), '/superadmin') ? 'superadmin_' : 'tenant_admin_';
        $event->setResponse(new RedirectResponse($this->router->generate($targetRoute)));
    }
}

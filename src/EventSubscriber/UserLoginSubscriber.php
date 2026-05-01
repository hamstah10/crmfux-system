<?php

namespace App\EventSubscriber;

use App\Entity\Core\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Event\SwitchUserEvent;

class UserLoginSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
            InteractiveLoginEvent::class => 'onInteractiveLogin',
            SwitchUserEvent::class => 'onSwitchUser',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $this->updateLastLoginAt($event->getUser());
    }

    public function onInteractiveLogin(InteractiveLoginEvent $event): void
    {
        $this->updateLastLoginAt($event->getAuthenticationToken()->getUser());
    }

    public function onSwitchUser(SwitchUserEvent $event): void
    {
        $this->updateLastLoginAt($event->getTargetUser());
    }

    private function updateLastLoginAt(mixed $user): void
    {
        if (!$user instanceof User) {
            return;
        }

        $now = new \DateTimeImmutable();
        $user->setLastLoginAt($now);
        $this->em->flush();
    }
}

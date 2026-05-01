<?php

namespace App\EventSubscriber;

use App\Entity\Core\ActivityLog;
use App\Entity\Core\User;
use App\Entity\CRM\Appointment;
use App\Entity\CRM\Customer;
use App\Entity\CRM\Lead;
use App\Entity\CRM\Order;
use App\Entity\CRM\Quote;
use App\Entity\CRM\Vehicle;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Symfony\Bundle\SecurityBundle\Security;

class ActivityLogSubscriber
{
    private const TRACKED = [
        Lead::class        => 'Lead',
        Customer::class    => 'Customer',
        Vehicle::class     => 'Vehicle',
        Quote::class       => 'Quote',
        Order::class       => 'Order',
        Appointment::class => 'Appointment',
    ];

    public function __construct(
        private readonly Security $security
    ) {}

    /** @var ActivityLog[] */
    private array $queuedLogs = [];
    private bool $isFlushing = false;

    public function postPersist(PostPersistEventArgs $args): void
    {
        $entity = $args->getObject();
        $type = self::TRACKED[$entity::class] ?? null;
        if ($type === null) {
            return;
        }

        $this->log($args->getObjectManager(), $entity, $type, strtolower($type) . '.created');
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        $type = self::TRACKED[$entity::class] ?? null;
        if ($type === null) {
            return;
        }

        $this->log($args->getObjectManager(), $entity, $type, strtolower($type) . '.updated');
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if ($this->isFlushing || $this->queuedLogs === []) {
            return;
        }

        $this->isFlushing = true;
        $em = $args->getObjectManager();
        if ($em instanceof EntityManagerInterface) {
            foreach ($this->queuedLogs as $log) {
                $em->persist($log);
            }
            $this->queuedLogs = [];
            $em->flush();
        }
        $this->isFlushing = false;
    }

    private function log(object $em, object $entity, string $type, string $action): void
    {
        $user = $this->security->getUser();
        $tenant = method_exists($entity, 'getTenant') ? $entity->getTenant() : null;

        if ($tenant === null) {
            return;
        }

        $log = new ActivityLog();
        $log->setTenant($tenant);
        $log->setAction($action);
        $log->setEntityType($type);
        $log->setEntityId((string) $entity->getId());

        if ($user instanceof User) {
            $log->setUser($user);
        }

        $this->queuedLogs[] = $log;
    }
}

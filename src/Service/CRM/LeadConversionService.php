<?php

namespace App\Service\CRM;

use App\Entity\Core\ActivityLog;
use App\Entity\Core\User;
use App\Entity\CRM\Customer;
use App\Entity\CRM\Lead;
use App\Entity\CRM\Vehicle;
use App\Enum\LeadStatus;
use Doctrine\ORM\EntityManagerInterface;

class LeadConversionService
{
    public function __construct(
        private readonly EntityManagerInterface $em
    ) {}

    public function convertLeadToCustomer(Lead $lead, User $user): Customer
    {
        if ($lead->isConverted()) {
            throw new \LogicException('Lead ist bereits konvertiert.');
        }

        $customer = new Customer();
        $customer->setTenant($lead->getTenant());
        $customer->setFirstName($lead->getFirstName());
        $customer->setLastName($lead->getLastName());
        $customer->setEmail($lead->getEmail());
        $customer->setPhone($lead->getPhone());
        $this->em->persist($customer);

        $vehicle = null;
        $lead->setCustomer($customer);
        $lead->setConvertedCustomer($customer);
        $lead->setStatus(LeadStatus::Converted);
        $lead->setConvertedAt(new \DateTimeImmutable());

        if ($vehicle) {
            $lead->setConvertedVehicle($vehicle);
        }

        $log = new ActivityLog();
        $log->setTenant($lead->getTenant());
        $log->setUser($user);
        $log->setAction('lead.converted');
        $log->setEntityType('Lead');
        $log->setEntityId((string) $lead->getId());
        $log->setContext(['customer_id' => (string) $customer->getId()]);
        $this->em->persist($log);

        $this->em->flush();

        return $customer;
    }
}

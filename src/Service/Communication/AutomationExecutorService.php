<?php

namespace App\Service\Communication;

use App\Entity\Communication\AutomationJob;
use App\Entity\Communication\AutomationRule;
use App\Entity\CRM\Appointment;
use App\Entity\CRM\Customer;
use App\Entity\CRM\Lead;
use App\Entity\CRM\Order;
use App\Entity\CRM\Quote;
use App\Entity\Billing\Invoice;
use Doctrine\ORM\EntityManagerInterface;

class AutomationExecutorService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MailService            $mailService,
    ) {}

    public function execute(AutomationJob $job): void
    {
        $rule = $job->getRule();
        if (!$rule || !$rule->isActive()) {
            return;
        }

        $template = $rule->getTemplate();
        if (!$template) {
            return;
        }

        $tenant  = $job->getTenant();
        $context = $this->buildContext($job);

        // Resolve recipient
        ['address' => $address, 'name' => $name] = $this->resolveRecipient($context);

        if (!$address) {
            throw new \RuntimeException('No recipient email address found for job #' . $job->getId());
        }

        $this->mailService->sendTemplateEmail(
            tenant:   $tenant,
            toAddress: $address,
            toName:    $name,
            template:  $template,
            context:   $context,
            customer:  $context['customer'] ?? null,
            lead:      $context['lead'] ?? null,
        );
    }

    private function buildContext(AutomationJob $job): array
    {
        $entityType = $job->getEntityType();
        $entityId   = $job->getEntityId();
        $context    = ['tenant' => $job->getTenant()];

        $entity = $this->em->find($entityType, $entityId);
        if (!$entity) {
            return $context;
        }

        match (true) {
            $entity instanceof Lead        => $context['lead']        = $entity,
            $entity instanceof Customer    => $context['customer']    = $entity,
            $entity instanceof Quote       => $context = array_merge($context, $this->contextFromQuote($entity)),
            $entity instanceof Order       => $context = array_merge($context, $this->contextFromOrder($entity)),
            $entity instanceof Invoice     => $context = array_merge($context, $this->contextFromInvoice($entity)),
            $entity instanceof Appointment => $context = array_merge($context, $this->contextFromAppointment($entity)),
            default                        => null,
        };

        return $context;
    }

    private function resolveRecipient(array $context): array
    {
        if (isset($context['lead']) && $context['lead'] instanceof Lead) {
            $lead = $context['lead'];
            return ['address' => $lead->getEmail() ?? '', 'name' => $lead->getFullName()];
        }
        if (isset($context['customer']) && $context['customer'] instanceof Customer) {
            $c = $context['customer'];
            return ['address' => $c->getEmail() ?? '', 'name' => $c->getDisplayName()];
        }
        return ['address' => null, 'name' => ''];
    }

    private function contextFromQuote(Quote $q): array
    {
        $ctx = ['quote' => $q];
        if ($q->getCustomer()) $ctx['customer'] = $q->getCustomer();
        if ($q->getLead())     $ctx['lead']     = $q->getLead();
        return $ctx;
    }

    private function contextFromOrder(Order $o): array
    {
        $ctx = ['order' => $o];
        if ($o->getCustomer()) $ctx['customer'] = $o->getCustomer();
        return $ctx;
    }

    private function contextFromInvoice(Invoice $i): array
    {
        $ctx = ['invoice' => $i];
        if ($i->getCustomer()) $ctx['customer'] = $i->getCustomer();
        return $ctx;
    }

    private function contextFromAppointment(Appointment $a): array
    {
        $ctx = ['appointment' => $a];
        if ($a->getCustomer()) $ctx['customer'] = $a->getCustomer();
        if ($a->getLead())     $ctx['lead']     = $a->getLead();
        return $ctx;
    }
}

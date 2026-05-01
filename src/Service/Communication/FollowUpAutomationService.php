<?php

namespace App\Service\Communication;

use App\Entity\Communication\EmailTemplate;
use App\Entity\Core\Tenant;
use App\Repository\FollowUpRepository;
use App\Repository\TenantRepository;
use Doctrine\ORM\EntityManagerInterface;

class FollowUpAutomationService
{
    public function __construct(
        private readonly TenantRepository       $tenantRepository,
        private readonly FollowUpRepository     $followUpRepository,
        private readonly MailService            $mailService,
        private readonly EntityManagerInterface $em,
    ) {}

    /**
     * Sends reminder emails for all follow-ups that are due today and not yet done.
     * Returns the number of reminders sent.
     */
    public function sendDueTodayReminders(): int
    {
        $tenants = $this->tenantRepository->findAll();
        $sent    = 0;

        foreach ($tenants as $tenant) {
            $sent += $this->processFollowUpsForTenant($tenant);
        }

        return $sent;
    }

    private function processFollowUpsForTenant(Tenant $tenant): int
    {
        $followUps = $this->followUpRepository->findDueToday($tenant);
        $count     = 0;

        foreach ($followUps as $followUp) {
            $template = $this->mailService->resolveTemplate($tenant, EmailTemplate::KEY_LEAD_FOLLOW_UP);
            if (!$template) {
                continue;
            }

            $customer = $followUp->getCustomer();
            $lead     = $followUp->getLead();

            $email = null;
            $name  = '';

            if ($customer && $customer->getEmail()) {
                $email = $customer->getEmail();
                $name  = $customer->getDisplayName();
            } elseif ($lead && $lead->getEmail()) {
                $email = $lead->getEmail();
                $name  = $lead->getFullName();
            }

            if (!$email) {
                continue;
            }

            try {
                $this->mailService->sendTemplateEmail(
                    tenant:    $tenant,
                    toAddress: $email,
                    toName:    $name,
                    template:  $template,
                    context:   [
                        'customer'   => $customer,
                        'lead'       => $lead,
                        'followup.title'       => $followUp->getTitle(),
                        'followup.description' => $followUp->getDescription() ?? '',
                        'followup.dueAt'       => $followUp->getDueAt()->format('d.m.Y'),
                    ],
                    customer: $customer,
                    lead:     $lead,
                );
                $count++;
            } catch (\Throwable) {
                // Log silently; don't abort remaining follow-ups
            }
        }

        return $count;
    }
}

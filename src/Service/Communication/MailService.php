<?php

namespace App\Service\Communication;

use App\Entity\Communication\EmailTemplate;
use App\Entity\Core\Tenant;
use App\Entity\CRM\CommunicationLog;
use App\Entity\CRM\Customer;
use App\Entity\CRM\Lead;
use App\Repository\Communication\EmailTemplateRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Address;

class MailService
{
    public function __construct(
        private readonly MailerInterface           $mailer,
        private readonly EmailTemplateRepository   $emailTemplateRepository,
        private readonly TemplateRendererService   $renderer,
        private readonly EntityManagerInterface    $em,
    ) {}

    /**
     * Sends an email using a stored EmailTemplate and logs it.
     * Returns the CommunicationLog entry.
     */
    public function sendTemplateEmail(
        Tenant       $tenant,
        string       $toAddress,
        string       $toName,
        EmailTemplate $template,
        array        $context = [],
        ?Customer    $customer = null,
        ?Lead        $lead = null,
    ): CommunicationLog {
        $rendered = $this->renderer->renderEmail($template, array_merge($context, ['tenant' => $tenant]));

        $log = $this->buildLog($tenant, $toAddress, $rendered['subject'], $rendered['body'], $customer, $lead);

        try {
            $email = $this->buildEmail($tenant, $toAddress, $toName, $rendered['subject'], $rendered['body']);
            $this->mailer->send($email);
            $log->setStatus('sent')->setSentAt(new \DateTimeImmutable());
        } catch (\Throwable $e) {
            $log->setStatus('failed')
                ->setFailedAt(new \DateTimeImmutable())
                ->setFailureReason(substr($e->getMessage(), 0, 1000));
        }

        $this->em->persist($log);
        $this->em->flush();

        return $log;
    }

    /**
     * Sends a raw (non-template) email and logs it.
     */
    public function sendRawEmail(
        Tenant    $tenant,
        string    $toAddress,
        string    $toName,
        string    $subject,
        string    $body,
        ?Customer $customer = null,
        ?Lead     $lead = null,
    ): CommunicationLog {
        $log = $this->buildLog($tenant, $toAddress, $subject, $body, $customer, $lead);

        try {
            $email = $this->buildEmail($tenant, $toAddress, $toName, $subject, $body);
            $this->mailer->send($email);
            $log->setStatus('sent')->setSentAt(new \DateTimeImmutable());
        } catch (\Throwable $e) {
            $log->setStatus('failed')
                ->setFailedAt(new \DateTimeImmutable())
                ->setFailureReason(substr($e->getMessage(), 0, 1000));
        }

        $this->em->persist($log);
        $this->em->flush();

        return $log;
    }

    /**
     * Resolves an EmailTemplate by key for a tenant (tenant override first, then global).
     */
    public function resolveTemplate(Tenant $tenant, string $key): ?EmailTemplate
    {
        // Tenant-specific override
        $template = $this->emailTemplateRepository->findOneBy([
            'tenant' => $tenant,
            'key'    => $key,
            'isActive' => true,
        ]);

        if ($template) {
            return $template;
        }

        // Fall back to global system template
        return $this->emailTemplateRepository->findOneBy([
            'tenant'           => null,
            'key'              => $key,
            'isSystemTemplate' => true,
            'isActive'         => true,
        ]);
    }

    // -------------------------------------------------------------------------

    private function buildEmail(
        Tenant $tenant,
        string $toAddress,
        string $toName,
        string $subject,
        string $body,
    ): Email {
        $fromAddress = $tenant->getEmail() ?? 'noreply@tuningflow.de';
        $fromName    = $tenant->getName();

        return (new Email())
            ->from(new Address($fromAddress, $fromName))
            ->to(new Address($toAddress, $toName))
            ->subject($subject)
            ->html($body)
            ->text(strip_tags($body));
    }

    private function buildLog(
        Tenant    $tenant,
        string    $toAddress,
        string    $subject,
        string    $body,
        ?Customer $customer,
        ?Lead     $lead,
    ): CommunicationLog {
        $log = (new CommunicationLog())
            ->setTenant($tenant)
            ->setChannel('email')
            ->setDirection('outgoing')
            ->setSubject($subject)
            ->setMessage($body)
            ->setStatus('queued')
            ->setProvider('symfony_mailer');

        if ($customer) {
            $log->setCustomer($customer);
        }
        if ($lead) {
            $log->setLead($lead);
        }

        return $log;
    }
}

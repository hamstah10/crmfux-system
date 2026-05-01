<?php

namespace App\Service\Communication;

use App\Entity\Communication\EmailTemplate;
use App\Entity\Communication\MessageTemplate;
use App\Entity\CRM\Appointment;
use App\Entity\CRM\Customer;
use App\Entity\CRM\Lead;
use App\Entity\CRM\Order;
use App\Entity\CRM\Quote;
use App\Entity\Billing\Invoice;

class TemplateRendererService
{
    /**
     * Renders subject + body for an EmailTemplate with the given context variables.
     * Returns ['subject' => string, 'body' => string].
     */
    public function renderEmail(EmailTemplate $template, array $context = []): array
    {
        $vars = $this->buildVars($context);

        return [
            'subject' => $this->replace($template->getSubject(), $vars),
            'body'    => $this->replace($template->getBody(), $vars),
        ];
    }

    /**
     * Renders a MessageTemplate body with the given context variables.
     */
    public function renderMessage(MessageTemplate $template, array $context = []): string
    {
        $vars = $this->buildVars($context);
        return $this->replace($template->getMessage(), $vars);
    }

    /**
     * Renders a raw string (subject or body) against a context.
     */
    public function renderString(string $text, array $context = []): string
    {
        return $this->replace($text, $this->buildVars($context));
    }

    // -------------------------------------------------------------------------

    private function replace(string $text, array $vars): string
    {
        foreach ($vars as $key => $value) {
            $text = str_replace('{{ ' . $key . ' }}', (string) $value, $text);
            $text = str_replace('{{' . $key . '}}', (string) $value, $text);
        }
        return $text;
    }

    private function buildVars(array $context): array
    {
        $vars = [];

        if (isset($context['customer']) && $context['customer'] instanceof Customer) {
            $c = $context['customer'];
            $vars['customer.name']        = $c->getDisplayName();
            $vars['customer.firstName']   = $c->getFirstName() ?? '';
            $vars['customer.lastName']    = $c->getLastName() ?? '';
            $vars['customer.email']       = $c->getEmail() ?? '';
            $vars['customer.phone']       = $c->getPhone() ?? '';
            $vars['customer.number']      = $c->getCustomerNumber() ?? '';
        }

        if (isset($context['lead']) && $context['lead'] instanceof Lead) {
            $l = $context['lead'];
            $vars['lead.name']      = $l->getFullName();
            $vars['lead.firstName'] = $l->getFirstName() ?? '';
            $vars['lead.lastName']  = $l->getLastName() ?? '';
            $vars['lead.email']     = $l->getEmail() ?? '';
            $vars['lead.phone']     = $l->getPhone() ?? '';
            $vars['lead.number']    = $l->getLeadNumber() ?? '';
        }

        if (isset($context['quote']) && $context['quote'] instanceof Quote) {
            $q = $context['quote'];
            $vars['quote.number']     = $q->getQuoteNumber() ?? '';
            $vars['quote.total']      = number_format((float) $q->getTotalGross(), 2, ',', '.') . ' €';
            $vars['quote.validUntil'] = $q->getValidUntil()?->format('d.m.Y') ?? '';
        }

        if (isset($context['order']) && $context['order'] instanceof Order) {
            $o = $context['order'];
            $vars['order.number'] = $o->getOrderNumber() ?? '';
            $vars['order.total']  = number_format((float) $o->getTotalGross(), 2, ',', '.') . ' €';
        }

        if (isset($context['invoice']) && $context['invoice'] instanceof Invoice) {
            $i = $context['invoice'];
            $vars['invoice.number']  = $i->getInvoiceNumber() ?? '';
            $vars['invoice.total']   = number_format((float) $i->getGrossAmount(), 2, ',', '.') . ' €';
            $vars['invoice.dueDate'] = $i->getDueDate()?->format('d.m.Y') ?? '';
        }

        if (isset($context['appointment']) && $context['appointment'] instanceof Appointment) {
            $a = $context['appointment'];
            $vars['appointment.date']  = $a->getScheduledAt()->format('d.m.Y');
            $vars['appointment.time']  = $a->getScheduledAt()->format('H:i');
            $vars['appointment.title'] = $a->getTitle();
        }

        // Tenant / shop variables
        if (isset($context['tenant'])) {
            $t = $context['tenant'];
            $vars['shop.name']  = method_exists($t, 'getName') ? $t->getName() : '';
            $vars['shop.email'] = method_exists($t, 'getEmail') ? ($t->getEmail() ?? '') : '';
            $vars['shop.phone'] = method_exists($t, 'getPhone') ? ($t->getPhone() ?? '') : '';
        }

        // Raw overrides / extra vars
        foreach ($context as $key => $value) {
            if (is_scalar($value)) {
                $vars[$key] = (string) $value;
            }
        }

        return $vars;
    }
}

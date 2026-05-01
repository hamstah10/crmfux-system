<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Communication\AutomationRule;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class AutomationRuleCrudController extends AbstractTenantCrudController
{
    public static function getEntityFqcn(): string
    {
        return AutomationRule::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['name' => 'ASC'])
            ->setEntityLabelInSingular('Automations-Regel')
            ->setEntityLabelInPlural('Automations-Regeln')
            ->showEntityActionsInlined()
            ->setEntityPermission('ROLE_TENANT_ADMIN');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::BATCH_DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Name');

        yield ChoiceField::new('triggerKey', 'Auslöser')->setChoices([
            'Lead erstellt'                      => AutomationRule::TRIGGER_LEAD_CREATED,
            'Angebot gesendet'                   => AutomationRule::TRIGGER_QUOTE_SENT,
            'Angebot nicht angenommen (X Tage)'  => AutomationRule::TRIGGER_QUOTE_NOT_ACCEPTED,
            'Termin erstellt'                    => AutomationRule::TRIGGER_APPOINTMENT_CREATED,
            'Termin in X Stunden'                => AutomationRule::TRIGGER_APPOINTMENT_BEFORE,
            'Rechnung erstellt'                  => AutomationRule::TRIGGER_INVOICE_CREATED,
            'Rechnung bald fällig'               => AutomationRule::TRIGGER_INVOICE_DUE_SOON,
            'Rechnung überfällig'                => AutomationRule::TRIGGER_INVOICE_OVERDUE,
            'Auftrag abgeschlossen'              => AutomationRule::TRIGGER_ORDER_COMPLETED,
        ]);

        yield ChoiceField::new('channel', 'Kanal')->setChoices([
            'E-Mail'   => 'email',
            'WhatsApp' => 'whatsapp',
            'SMS'      => 'sms',
            'Intern'   => 'internal',
        ]);

        yield IntegerField::new('delayMinutes', 'Verzögerung (Min.)')->setRequired(false);

        yield AssociationField::new('template', 'E-Mail-Vorlage')->setRequired(false);

        yield BooleanField::new('isActive', 'Aktiv');

        yield DateTimeField::new('createdAt', 'Erstellt')->onlyOnIndex();
    }
}

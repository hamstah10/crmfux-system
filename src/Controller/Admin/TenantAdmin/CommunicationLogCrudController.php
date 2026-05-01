<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\CRM\CommunicationLog;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class CommunicationLogCrudController extends AbstractTenantCrudController
{
    public static function getEntityFqcn(): string
    {
        return CommunicationLog::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setEntityLabelInSingular('Kommunikations-Log')
            ->setEntityLabelInPlural('Kommunikations-Logs')
            ->showEntityActionsInlined()
            ->setEntityPermission('ROLE_TENANT_USER');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('createdAt', 'Datum')->onlyOnIndex();

        yield TextField::new('channel', 'Kanal')->onlyOnIndex()
            ->formatValue(fn($v) => match($v) {
                'email'    => '<span class="badge bg-primary">E-Mail</span>',
                'phone'    => '<span class="badge bg-info text-dark">Telefon</span>',
                'whatsapp' => '<span class="badge bg-success">WhatsApp</span>',
                'sms'      => '<span class="badge bg-warning text-dark">SMS</span>',
                'internal' => '<span class="badge bg-secondary">Intern</span>',
                default    => $v,
            });

        yield TextField::new('status', 'Status')->onlyOnIndex()
            ->formatValue(fn($v) => match($v) {
                'sent'      => '<span class="badge bg-success">Gesendet</span>',
                'delivered' => '<span class="badge bg-success">Zugestellt</span>',
                'failed'    => '<span class="badge bg-danger">Fehlgeschlagen</span>',
                'queued'    => '<span class="badge bg-warning text-dark">In Warteschlange</span>',
                'received'  => '<span class="badge bg-info text-dark">Empfangen</span>',
                'internal'  => '<span class="badge bg-secondary">Intern</span>',
                default     => $v,
            });

        yield AssociationField::new('customer', 'Kunde')->setRequired(false)->onlyOnIndex();
        yield AssociationField::new('lead', 'Lead')->setRequired(false)->onlyOnIndex();
        yield TextField::new('subject', 'Betreff')->onlyOnIndex();

        // Detail view
        yield DateTimeField::new('createdAt', 'Datum')->onlyOnDetail();
        yield TextField::new('channel', 'Kanal')->onlyOnDetail();
        yield TextField::new('direction', 'Richtung')->onlyOnDetail();
        yield TextField::new('status', 'Status')->onlyOnDetail();
        yield TextField::new('subject', 'Betreff')->onlyOnDetail();
        yield TextareaField::new('message', 'Nachricht')->renderAsHtml()->onlyOnDetail();
        yield AssociationField::new('customer', 'Kunde')->onlyOnDetail();
        yield AssociationField::new('lead', 'Lead')->onlyOnDetail();
        yield AssociationField::new('invoice', 'Rechnung')->onlyOnDetail();
        yield AssociationField::new('appointment', 'Termin')->onlyOnDetail();
        yield TextField::new('provider', 'Provider')->onlyOnDetail();
        yield TextField::new('providerMessageId', 'Provider-ID')->onlyOnDetail();
        yield DateTimeField::new('sentAt', 'Gesendet')->onlyOnDetail();
        yield DateTimeField::new('failedAt', 'Fehlgeschlagen')->onlyOnDetail();
        yield TextField::new('failureReason', 'Fehlergrund')->onlyOnDetail();
    }
}

<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Billing\Invoice;
use App\Entity\Billing\InvoiceSyncLog;
use App\Enum\InvoiceProvider;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;

class InvoiceSyncLogCrudController extends AbstractTenantCrudController
{
    public static function getEntityFqcn(): string
    {
        return InvoiceSyncLog::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setEntityLabelInSingular('Rechnungs-Sync-Log')
            ->setEntityLabelInPlural('Rechnungs-Sync-Logs')
            ->showEntityActionsInlined()
            ->setEntityPermission('ROLE_TENANT_USER');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('provider', 'Provider')->setChoices([
                'Lexoffice' => 'lexoffice',
                'Intern' => 'internal',
                'SevDesk' => 'sevdesk',
                'DATEV Export' => 'datev_export',
            ]))
            ->add(ChoiceFilter::new('status', 'Status')->setChoices([
                'Erfolg' => 'success',
                'Fehler' => 'failed',
                'Pending' => 'pending',
            ]))
            ->add(EntityFilter::new('invoice', 'Rechnung')->setFormTypeOption('class', Invoice::class));
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('createdAt', 'Zeitpunkt')->onlyOnIndex();
        yield AssociationField::new('invoice', 'Rechnung')->onlyOnIndex();
        yield ChoiceField::new('provider', 'Provider')
            ->setChoices(InvoiceProvider::cases())
            ->formatValue(fn(?InvoiceProvider $v) => $v?->label())
            ->onlyOnIndex();
        yield TextField::new('action', 'Action')->onlyOnIndex();
        yield TextField::new('status', 'Status')->onlyOnIndex()
            ->formatValue(fn (?string $v) => match ($v) {
                'success' => '<span class="badge bg-success">Erfolg</span>',
                'failed' => '<span class="badge bg-danger">Fehler</span>',
                'pending' => '<span class="badge bg-warning text-dark">Pending</span>',
                default => (string) $v,
            });
        yield TextField::new('errorMessage', 'Fehler')->onlyOnIndex();

        yield DateTimeField::new('createdAt', 'Zeitpunkt')->onlyOnDetail();
        yield AssociationField::new('invoice', 'Rechnung')->onlyOnDetail();
        yield ChoiceField::new('provider', 'Provider')
            ->setChoices(InvoiceProvider::cases())
            ->formatValue(fn(?InvoiceProvider $v) => $v?->label())
            ->onlyOnDetail();
        yield TextField::new('action', 'Action')->onlyOnDetail();
        yield TextField::new('status', 'Status')->onlyOnDetail();
        yield TextField::new('errorMessage', 'Fehler')->onlyOnDetail();
        yield TextareaField::new('requestPayload', 'Request Payload')
            ->formatValue(fn ($v) => is_array($v) ? json_encode($v, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : (string) $v)
            ->onlyOnDetail();
        yield TextareaField::new('responsePayload', 'Response Payload')
            ->formatValue(fn ($v) => is_array($v) ? json_encode($v, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : (string) $v)
            ->onlyOnDetail();
    }
}

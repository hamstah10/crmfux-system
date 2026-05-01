<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Widget\WidgetSubmission;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class WidgetSubmissionCrudController extends AbstractTenantCrudController
{
    public static function getEntityFqcn(): string
    {
        return WidgetSubmission::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setEntityLabelInSingular('Widget-Anfrage')
            ->setEntityLabelInPlural('Widget-Anfragen')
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
        yield TextField::new('status', 'Status')->onlyOnIndex()
            ->formatValue(fn($v) => match($v) {
                'received'     => '<span class="badge bg-info text-dark">Empfangen</span>',
                'lead_created' => '<span class="badge bg-success">Lead erstellt</span>',
                'failed'       => '<span class="badge bg-danger">Fehlgeschlagen</span>',
                'spam'         => '<span class="badge bg-secondary">Spam</span>',
                default        => $v,
            });
        yield AssociationField::new('lead', 'Lead')->setRequired(false)->onlyOnIndex();
        yield TextField::new('ipAddress', 'IP')->onlyOnIndex();
        yield TextField::new('sourceUrl', 'Seite')->onlyOnIndex();

        // Detail view
        yield DateTimeField::new('createdAt', 'Datum')->onlyOnDetail();
        yield TextField::new('status', 'Status')->onlyOnDetail();
        yield AssociationField::new('lead', 'Lead')->setRequired(false)->onlyOnDetail();
        yield AssociationField::new('widgetConfig', 'Widget Config')->setRequired(false)->onlyOnDetail();
        yield TextField::new('sourceUrl', 'Quell-URL')->onlyOnDetail();
        yield TextField::new('referrerUrl', 'Referrer')->onlyOnDetail();
        yield TextField::new('ipAddress', 'IP-Adresse')->onlyOnDetail();
        yield TextField::new('privacyAccepted', 'Datenschutz akzeptiert')->onlyOnDetail();
        yield DateTimeField::new('privacyAcceptedAt', 'Akzeptiert um')->onlyOnDetail();
    }
}

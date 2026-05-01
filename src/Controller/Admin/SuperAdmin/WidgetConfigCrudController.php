<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\Widget\WidgetConfig;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class WidgetConfigCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return WidgetConfig::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setEntityLabelInSingular('Widget Config')
            ->setEntityLabelInPlural('Widget Configs')
            ->showEntityActionsInlined();
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::BATCH_DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        // Index
        yield AssociationField::new('tenant', 'Tenant')->onlyOnIndex();
        yield BooleanField::new('isActive', 'Aktiv')->onlyOnIndex();
        yield TextField::new('title', 'Titel')->onlyOnIndex();
        yield TextField::new('layoutVariant', 'Layout')->onlyOnIndex();
        yield BooleanField::new('trackingEnabled', 'Tracking')->onlyOnIndex();
        yield DateTimeField::new('createdAt', 'Erstellt')->onlyOnIndex();
        yield DateTimeField::new('updatedAt', 'Geändert')->onlyOnIndex();

        // Forms (new + edit)
        yield AssociationField::new('tenant', 'Tenant')->onlyOnForms();
        yield BooleanField::new('isActive', 'Aktiv')->onlyOnForms();
        yield TextField::new('title', 'Titel')->onlyOnForms();
        yield TextField::new('subtitle', 'Untertitel')->onlyOnForms()->setRequired(false);
        yield TextField::new('buttonText', 'Button-Text')->onlyOnForms();
        yield TextField::new('successTitle', 'Erfolgs-Titel')->onlyOnForms()->setRequired(false);
        yield TextareaField::new('successMessage', 'Erfolgs-Nachricht')->onlyOnForms()->setRequired(false);
        yield TextField::new('primaryColor', 'Primärfarbe (hex)')->onlyOnForms()->setRequired(false);
        yield TextField::new('backgroundColor', 'Hintergrundfarbe (hex)')->onlyOnForms()->setRequired(false);
        yield TextField::new('textColor', 'Textfarbe (hex)')->onlyOnForms()->setRequired(false);
        yield ChoiceField::new('layoutVariant', 'Layout')->onlyOnForms()->setChoices([
            'Standard' => 'default',
            'Kompakt'  => 'compact',
            'Fullpage' => 'fullpage',
        ]);
        yield BooleanField::new('collectPhone', 'Telefon erfassen')->onlyOnForms();
        yield BooleanField::new('requirePhone', 'Telefon Pflichtfeld')->onlyOnForms();
        yield BooleanField::new('collectEmail', 'E-Mail erfassen')->onlyOnForms();
        yield BooleanField::new('requireEmail', 'E-Mail Pflichtfeld')->onlyOnForms();
        yield BooleanField::new('collectVin', 'FIN erfassen')->onlyOnForms();
        yield BooleanField::new('collectLicensePlate', 'Kennzeichen erfassen')->onlyOnForms();
        yield BooleanField::new('collectMileage', 'Kilometerstand erfassen')->onlyOnForms();
        yield BooleanField::new('requirePrivacyConsent', 'Datenschutz-Checkbox')->onlyOnForms();
        yield TextField::new('privacyUrl', 'Datenschutz-URL')->onlyOnForms()->setRequired(false);
        yield TextField::new('redirectUrl', 'Redirect-URL nach Absenden')->onlyOnForms()->setRequired(false);
        yield BooleanField::new('trackingEnabled', 'Tracking aktiv')->onlyOnForms();
        yield TextareaField::new('customCss', 'Custom CSS')->onlyOnForms()->setRequired(false)->setNumOfRows(6);

        // Detail
        yield AssociationField::new('tenant', 'Tenant')->onlyOnDetail();
        yield BooleanField::new('isActive', 'Aktiv')->onlyOnDetail();
        yield TextField::new('title', 'Titel')->onlyOnDetail();
        yield TextField::new('subtitle', 'Untertitel')->onlyOnDetail();
        yield TextField::new('buttonText', 'Button-Text')->onlyOnDetail();
        yield TextField::new('primaryColor', 'Primärfarbe')->onlyOnDetail();
        yield TextField::new('layoutVariant', 'Layout')->onlyOnDetail();
        yield BooleanField::new('collectPhone', 'Telefon')->onlyOnDetail();
        yield BooleanField::new('collectEmail', 'E-Mail')->onlyOnDetail();
        yield BooleanField::new('requirePrivacyConsent', 'Datenschutz-Checkbox')->onlyOnDetail();
        yield BooleanField::new('trackingEnabled', 'Tracking')->onlyOnDetail();
        yield DateTimeField::new('createdAt', 'Erstellt am')->onlyOnDetail();
    }
}

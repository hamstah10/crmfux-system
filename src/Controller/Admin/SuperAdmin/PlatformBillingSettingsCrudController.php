<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\PlatformBilling\PlatformBillingSettings;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class PlatformBillingSettingsCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return PlatformBillingSettings::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Abrechnungseinstellung')
            ->setEntityLabelInPlural('Abrechnungseinstellungen');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addFieldset('Firma');
        yield TextField::new('companyName', 'Firmenname');
        yield TextField::new('legalName', 'Rechtsform / Firmenzusatz')->setRequired(false);

        yield FormField::addFieldset('Adresse');
        yield TextField::new('street', 'Straße')->setRequired(false);
        yield TextField::new('houseNumber', 'Hausnummer')->setRequired(false);
        yield TextField::new('postalCode', 'PLZ')->setRequired(false);
        yield TextField::new('city', 'Stadt')->setRequired(false);
        yield TextField::new('country', 'Land')->setRequired(false);

        yield FormField::addFieldset('Kontakt');
        yield TextField::new('email', 'E-Mail')->setRequired(false);
        yield TextField::new('phone', 'Telefon')->setRequired(false);
        yield TextField::new('website', 'Website')->setRequired(false);

        yield FormField::addFieldset('Steuer');
        yield TextField::new('taxNumber', 'Steuernummer')->setRequired(false);
        yield TextField::new('vatId', 'USt-IdNr.')->setRequired(false);
        yield TextField::new('commercialRegister', 'Handelsregister')->setRequired(false);
        yield TextField::new('commercialRegisterNumber', 'HR-Nummer')->setRequired(false);
        yield BooleanField::new('isVatEnabled', 'MwSt aktiv');
        yield NumberField::new('defaultVatRate', 'Standard-MwSt %')->setNumDecimals(2);

        yield FormField::addFieldset('Bank');
        yield TextField::new('accountHolder', 'Kontoinhaber')->setRequired(false);
        yield TextField::new('bankName', 'Bank')->setRequired(false);
        yield TextField::new('iban', 'IBAN')->setRequired(false);
        yield TextField::new('bic', 'BIC')->setRequired(false);

        yield FormField::addFieldset('Rechnungsstandard');
        yield TextField::new('invoicePrefix', 'Prefix');
        yield IntegerField::new('defaultPaymentDueDays', 'Zahlungsziel (Tage)');
        yield TextField::new('defaultCurrency', 'Währung');
        yield TextareaField::new('invoicePaymentTerms', 'Zahlungsbedingungen')->setRequired(false);
        yield TextareaField::new('invoiceFooterText', 'Fußtext')->setRequired(false);

        yield FormField::addFieldset('System')->onlyOnForms();
        yield DateTimeField::new('createdAt', 'Erstellt')->onlyOnForms()->setFormTypeOption('disabled', true);
        yield DateTimeField::new('updatedAt', 'Aktualisiert')->onlyOnForms()->setFormTypeOption('disabled', true);
    }
}

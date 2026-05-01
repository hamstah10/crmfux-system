<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\PlatformBilling\PlatformAddon;
use App\Enum\AddonBillingType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class PlatformAddonCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return PlatformAddon::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Add-on')
            ->setEntityLabelInPlural('Add-ons')
            ->setDefaultSort(['sortOrder' => 'ASC', 'name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        $billingChoices = [];
        foreach (AddonBillingType::cases() as $b) {
            $billingChoices[$b->label()] = $b;
        }

        // ── Index ──────────────────────────────────────────────────────────────
        yield TextField::new('addonKey', 'Key')->onlyOnIndex();
        yield TextField::new('name', 'Name');
        yield TextField::new('category', 'Kategorie')->onlyOnIndex();
        yield ChoiceField::new('billingType', 'Billing-Typ')
            ->setChoices($billingChoices)
            ->formatValue(fn(mixed $v) => $v instanceof AddonBillingType ? $v->label() : '—')
            ->onlyOnIndex();
        yield MoneyField::new('monthlyPriceNet', 'Monatlich')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnIndex();
        yield MoneyField::new('oneTimePriceNet', 'Einmalig')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnIndex();
        yield TextField::new('unitName', 'Einheit')->onlyOnIndex();
        yield BooleanField::new('isQuantityBased', 'Mengenbasiert')->renderAsSwitch(false)->onlyOnIndex();
        yield BooleanField::new('isActive', 'Aktiv')->renderAsSwitch(false)->onlyOnIndex();

        // ── Allgemein ──────────────────────────────────────────────────────────
        yield FormField::addFieldset('Allgemein')->onlyOnForms();
        yield TextField::new('addonKey', 'Key')->onlyOnForms();
        yield TextField::new('name', 'Name')->onlyOnForms();
        yield TextareaField::new('description', 'Beschreibung')->onlyOnForms();
        yield TextField::new('category', 'Kategorie')->onlyOnForms()->setRequired(false);
        yield IntegerField::new('sortOrder', 'Sortierung')->onlyOnForms();

        // ── Billing ────────────────────────────────────────────────────────────
        yield FormField::addFieldset('Abrechnungsmodell')->onlyOnForms();
        yield ChoiceField::new('billingType', 'Billing-Typ')
            ->setChoices($billingChoices)
            ->setFormTypeOption('choice_label', fn(AddonBillingType $b) => $b->label())
            ->onlyOnForms();
        yield TextField::new('unitName', 'Einheit (z.B. "Benutzer", "10 GB")')->onlyOnForms()->setRequired(false);
        yield BooleanField::new('isQuantityBased', 'Mengenbasiert')->onlyOnForms();
        yield IntegerField::new('includedQuantity', 'Standard-Menge inkl.')->onlyOnForms();
        yield IntegerField::new('maxQuantity', 'Max-Menge')->onlyOnForms()->setRequired(false);

        // ── Preise ─────────────────────────────────────────────────────────────
        yield FormField::addFieldset('Preise')->onlyOnForms();
        yield MoneyField::new('monthlyPriceNet', 'Monatlich (netto)')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnForms();
        yield MoneyField::new('yearlyPriceNet', 'Jährlich (netto)')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnForms();
        yield MoneyField::new('oneTimePriceNet', 'Einmalig (netto)')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnForms();
        yield MoneyField::new('setupFeeNet', 'Setup-Gebühr (netto)')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnForms();
        yield NumberField::new('taxRate', 'MwSt %')->setNumDecimals(2)->onlyOnForms();
        yield TextField::new('currency', 'Währung')->onlyOnForms();

        // ── Abhängigkeiten ────────────────────────────────────────────────────
        yield FormField::addFieldset('Abhängigkeiten')->onlyOnForms();
        yield ArrayField::new('requiresModuleKeys', 'Benötigt Module (Keys)')->onlyOnForms();

        // ── Status ────────────────────────────────────────────────────────────
        yield FormField::addFieldset('Status')->onlyOnForms();
        yield BooleanField::new('isActive', 'Aktiv')->onlyOnForms();
    }
}

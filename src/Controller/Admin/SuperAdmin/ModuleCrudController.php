<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\Core\Module;
use App\Enum\ModuleCategory;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class ModuleCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Module::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Modul')
            ->setEntityLabelInPlural('Module & Preise')
            ->setDefaultSort(['sortOrder' => 'ASC', 'name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        $categoryChoices = [];
        foreach (ModuleCategory::cases() as $c) {
            $categoryChoices[$c->label()] = $c;
        }

        // ── Index ──────────────────────────────────────────────────────────────
        yield IdField::new('id')->onlyOnIndex();
        yield TextField::new('key', 'Key')->onlyOnIndex();
        yield TextField::new('name', 'Name');
        yield ChoiceField::new('category', 'Kategorie')
            ->setChoices($categoryChoices)
            ->formatValue(fn(mixed $v) => $v instanceof ModuleCategory ? $v->label() : '—')
            ->onlyOnIndex();
        yield BooleanField::new('isCore', 'Core')->renderAsSwitch(false)->onlyOnIndex();
        yield BooleanField::new('isBookable', 'Buchbar')->renderAsSwitch(false)->onlyOnIndex();
        yield BooleanField::new('isAddon', 'Add-on')->renderAsSwitch(false)->onlyOnIndex();
        yield MoneyField::new('monthlyPriceNet', 'Monatlich')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnIndex();
        yield MoneyField::new('yearlyPriceNet', 'Jährlich')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnIndex();
        yield MoneyField::new('setupFeeNet', 'Setup')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnIndex();
        yield BooleanField::new('isActive', 'Aktiv')->renderAsSwitch(false)->onlyOnIndex();

        // ── Allgemein ─────────────────────────────────────────────────────────
        yield FormField::addFieldset('Allgemein')->onlyOnForms();
        yield TextField::new('key', 'Modul-Key')->setHelp('z. B. crm_core, billing, vehicle_api');
        yield TextField::new('name', 'Name');
        yield TextField::new('shortDescription', 'Kurzbeschreibung')->hideOnIndex();
        yield TextareaField::new('description', 'Beschreibung')->hideOnIndex();

        // ── Kategorie & Anzeige ───────────────────────────────────────────────
        yield FormField::addFieldset('Kategorie & Anzeige')->onlyOnForms();
        yield ChoiceField::new('category', 'Kategorie')
            ->setChoices($categoryChoices)
            ->setFormTypeOption('choice_label', fn(ModuleCategory $c) => $c->label())
            ->onlyOnForms();
        yield TextField::new('icon', 'Icon (Font Awesome class)')->hideOnIndex();
        yield TextField::new('color', 'Farbe (Hex)')->hideOnIndex();
        yield IntegerField::new('sortOrder', 'Sortierung')->hideOnIndex();

        // ── Preise ────────────────────────────────────────────────────────────
        yield FormField::addFieldset('Preise')->onlyOnForms();
        yield MoneyField::new('monthlyPriceNet', 'Monatlich (netto)')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnForms();
        yield MoneyField::new('yearlyPriceNet', 'Jährlich (netto)')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnForms();
        yield MoneyField::new('setupFeeNet', 'Setup-Gebühr (netto)')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnForms();
        yield NumberField::new('taxRate', 'MwSt. (%)')->onlyOnForms();
        yield TextField::new('currency', 'Währung')->onlyOnForms();

        // ── Abhängigkeiten ────────────────────────────────────────────────────
        yield FormField::addFieldset('Abhängigkeiten & Plan-Zuordnung')->onlyOnForms();
        yield ArrayField::new('requiresModuleKeys', 'Benötigt Module (Keys)')->hideOnIndex();
        yield ArrayField::new('conflictsWithModuleKeys', 'Konflikt mit (Keys)')->hideOnIndex();
        yield ArrayField::new('defaultIncludedInPlans', 'Standardmäßig in Paketen (Keys)')->hideOnIndex();

        // ── Status ────────────────────────────────────────────────────────────
        yield FormField::addFieldset('Status & Flags')->onlyOnForms();
        yield BooleanField::new('isCore', 'Core-Modul (immer aktiv)')->onlyOnForms();
        yield BooleanField::new('isActive', 'Aktiv')->onlyOnForms();
        yield BooleanField::new('isPublic', 'Öffentlich (auf Pricing-Seite zeigen)')->onlyOnForms();
        yield BooleanField::new('isBookable', 'Einzeln buchbar')->onlyOnForms();
        yield BooleanField::new('isAddon', 'Add-on Modul')->onlyOnForms();
        yield BooleanField::new('isComingSoon', 'Coming Soon')->onlyOnForms();
        yield BooleanField::new('isBeta', 'Beta')->onlyOnForms();

        // ── Trial ─────────────────────────────────────────────────────────────
        yield FormField::addFieldset('Trial')->onlyOnForms();
        yield BooleanField::new('trialAvailable', 'Trial verfügbar')->onlyOnForms();
        yield IntegerField::new('trialDays', 'Trial-Tage')->onlyOnForms();
    }
}

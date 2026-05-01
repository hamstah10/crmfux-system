<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\Core\Module;
use App\Entity\Core\SubscriptionPlan;
use App\Entity\PlatformBilling\PlatformAddon;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class SubscriptionPlanCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    public static function getEntityFqcn(): string
    {
        return SubscriptionPlan::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['sortOrder' => 'ASC', 'name' => 'ASC'])
            ->setEntityLabelInSingular('Paket')
            ->setEntityLabelInPlural('Pakete');
    }

    public function configureFields(string $pageName): iterable
    {
        $moduleChoices = $this->loadModuleChoices();
        $addonChoices  = $this->loadAddonChoices();

        // ── Index ──────────────────────────────────────────────────────────────
        yield TextField::new('name', 'Paket')->onlyOnIndex();
        yield TextField::new('key', 'Key')->onlyOnIndex();
        yield MoneyField::new('monthlyPriceNet', 'Monatlich')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnIndex();
        yield MoneyField::new('yearlyPriceNet', 'Jährlich')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnIndex();
        yield MoneyField::new('setupFeeNet', 'Setup')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnIndex();
        yield TextField::new('includedModulesSummary', 'Module')->onlyOnIndex();
        yield BooleanField::new('isPublic', 'Öffentlich')->renderAsSwitch(false)->onlyOnIndex();
        yield BooleanField::new('isPopular', 'Beliebt')->renderAsSwitch(false)->onlyOnIndex();
        yield BooleanField::new('isActive', 'Aktiv')->renderAsSwitch(false)->onlyOnIndex();

        // ── Allgemein ──────────────────────────────────────────────────────────
        yield FormField::addFieldset('Allgemein')->onlyOnForms();
        yield TextField::new('key', 'Key')->onlyOnForms();
        yield TextField::new('name', 'Name')->onlyOnForms();
        yield TextField::new('badge', 'Badge (z.B. "Beliebt")')->onlyOnForms()->setRequired(false);
        yield TextareaField::new('description', 'Beschreibung')->onlyOnForms();
        yield IntegerField::new('sortOrder', 'Sortierung')->onlyOnForms();

        // ── Preise ─────────────────────────────────────────────────────────────
        yield FormField::addFieldset('Preise')->onlyOnForms();
        yield MoneyField::new('monthlyPriceNet', 'Monatspreis (netto)')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnForms();
        yield MoneyField::new('yearlyPriceNet', 'Jahrespreis (netto)')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnForms();
        yield MoneyField::new('setupFeeNet', 'Setup-Fee (netto)')
            ->setCurrency('EUR')->setStoredAsCents(false)->onlyOnForms();
        yield NumberField::new('taxRate', 'MwSt %')->setNumDecimals(2)->onlyOnForms();
        yield TextField::new('currency', 'Währung')->onlyOnForms();

        // ── Enthaltene Module ──────────────────────────────────────────────────
        yield FormField::addFieldset('Enthaltene Module')->onlyOnForms();
        yield ChoiceField::new('includedModuleKeys', 'Module (Keys)')
            ->setChoices($moduleChoices)
            ->allowMultipleChoices()
            ->renderExpanded()
            ->onlyOnForms();

        // ── Add-ons ───────────────────────────────────────────────────────────
        yield FormField::addFieldset('Enthaltene Add-ons')->onlyOnForms();
        yield TextareaField::new('includedAddonsJson', 'Add-ons (JSON)')
            ->setNumOfRows(4)
            ->setHelp('z. B. {"extra_widget_domain": 1, "extra_user": 2}')
            ->onlyOnForms();

        // ── Limits ────────────────────────────────────────────────────────────
        yield FormField::addFieldset('Limits (JSON)')->onlyOnForms();
        yield TextareaField::new('limitsJsonText', 'Limits-JSON')
            ->setNumOfRows(8)
            ->setHelp('z. B. {"users":3,"leadsPerMonth":500,"apiRequestsPerMonth":10000,"storageGb":5}')
            ->onlyOnForms();

        // ── Sichtbarkeit ──────────────────────────────────────────────────────
        yield FormField::addFieldset('Sichtbarkeit')->onlyOnForms();
        yield BooleanField::new('isActive', 'Aktiv')->onlyOnForms();
        yield BooleanField::new('isPublic', 'Öffentlich (Pricing-Seite)')->onlyOnForms();
        yield BooleanField::new('isPopular', 'Beliebt (highlight)')->onlyOnForms();
        yield BooleanField::new('isCustom', 'Custom-Preis (Enterprise)')->onlyOnForms();

        // ── System ────────────────────────────────────────────────────────────
        yield FormField::addFieldset('System')->onlyOnDetail();
        yield DateTimeField::new('createdAt', 'Erstellt')->onlyOnDetail();
        yield DateTimeField::new('updatedAt', 'Aktualisiert')->onlyOnDetail();
    }

    public function updateEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof SubscriptionPlan) {
            $entityInstance->touchUpdatedAt();
        }
        parent::updateEntity($entityManager, $entityInstance);
    }

    /** @return array<string, string> */
    private function loadModuleChoices(): array
    {
        $modules = $this->em->getRepository(Module::class)->findBy(['isActive' => true], ['sortOrder' => 'ASC', 'name' => 'ASC']);
        $choices = [];
        foreach ($modules as $module) {
            $choices[$module->getName() . ' (' . $module->getKey() . ')'] = $module->getKey();
        }
        return $choices;
    }

    /** @return array<string, string> */
    private function loadAddonChoices(): array
    {
        try {
            $addons = $this->em->getRepository(PlatformAddon::class)->findBy(['isActive' => true], ['sortOrder' => 'ASC', 'name' => 'ASC']);
        } catch (\Throwable) {
            return [];
        }
        $choices = [];
        foreach ($addons as $addon) {
            $choices[$addon->getName() . ' (' . $addon->getAddonKey() . ')'] = $addon->getAddonKey();
        }
        return $choices;
    }
}

<?php

namespace App\Command;

use App\Entity\Core\Module;
use App\Entity\Core\SubscriptionPlan;
use App\Entity\PlatformBilling\PlatformAddon;
use App\Enum\AddonBillingType;
use App\Enum\ModuleCategory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-pricing-catalog',
    description: 'Idempotent seed for modules, addons and subscription plans (SaaS pricing).',
)]
class SeedPricingCatalogCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->section('Modules');
        $this->seedModules($io);

        $io->section('Add-ons');
        $this->seedAddons($io);

        $io->section('Subscription Plans');
        $this->seedPlans($io);

        $this->em->flush();
        $io->success('Pricing catalog seeded.');
        return Command::SUCCESS;
    }

    private function seedModules(SymfonyStyle $io): void
    {
        $modules = [
            ['crm_core', 'CRM Core', ModuleCategory::Core, true, false, false, '0.00', '0.00', '0.00',
             'Basis-CRM mit Leads, Kunden, Fahrzeugen, Angeboten, Aufträgen, Terminen und Follow-ups.', null, 'fa-users', '#5096ff', 1],

            ['catalog', 'Produkte & Dienstleistungen', ModuleCategory::Sales, false, true, false, '29.00', '290.00', '0.00',
             'Eigene Services, Pakete, Produkte, Zusatzoptionen, Preise, Medien und Margen verwalten.', null, 'fa-boxes', '#a855f7', 5],

            ['billing', 'Rechnungen', ModuleCategory::Billing, false, true, false, '29.00', '290.00', '0.00',
             'Rechnungen aus Aufträgen erstellen, PDF erzeugen, Zahlungsstatus verwalten.', null, 'fa-file-invoice', '#f59e0b', 10],

            ['communication', 'Kommunikation', ModuleCategory::Automation, false, true, false, '29.00', '290.00', '0.00',
             'E-Mail-Vorlagen, Follow-ups, Terminbestätigungen und vorbereitete WhatsApp-Texte.', null, 'fa-envelope', '#22c55e', 15],

            ['vehicle_api', 'Fahrzeugdaten-API', ModuleCategory::Data, false, true, false, '79.00', '790.00', '99.00',
             'Fahrzeugtyp, Marke, Baureihe, Modell, Motor, Stages und Leistungsdaten per API übernehmen.', null, 'fa-car', '#06b6d4', 20],

            ['website_widget', 'Website-Widget', ModuleCategory::Marketing, false, true, false, '49.00', '490.00', '99.00',
             'Einbettbarer Chiptuning-Konfigurator für Händler-Websites.', ['vehicle_api'], 'fa-code', '#34d399', 25],

            ['payments', 'Zahlungen', ModuleCategory::Billing, false, true, false, '39.00', '390.00', '49.00',
             'Zahlungslinks, Anzahlungen, Restzahlungen, Banküberweisung, Stripe/PayPal Vorbereitung.', null, 'fa-credit-card', '#ef4444', 30],

            ['analytics', 'Analytics', ModuleCategory::Analytics, false, true, false, '39.00', '390.00', '0.00',
             'Leads, Conversion, Umsatz, Top-Stages, Top-Fahrzeuge und Widget-Performance auswerten.', null, 'fa-chart-line', '#3b82f6', 35],

            ['file_upload', 'File-Upload', ModuleCategory::Operations, false, true, false, '59.00', '590.00', '99.00',
             'Originalfiles, fertige Files, ECU-Daten, Bearbeitungsstatus und Download-Workflow.', null, 'fa-upload', '#8b5cf6', 40],

            ['partner_portal', 'Partnerportal', ModuleCategory::Enterprise, false, true, false, '99.00', '990.00', '199.00',
             'B2B-Partner, Wiederverkäufer, Sonderpreise und eigene Partner-Dashboards.', null, 'fa-handshake', '#ec4899', 45],

            ['lexoffice_integration', 'Lexoffice-Integration', ModuleCategory::Integration, false, true, true, '19.00', '190.00', '49.00',
             'Rechnungen und Kontakte optional mit Lexoffice synchronisieren.', ['billing'], 'fa-plug', '#fb923c', 50],
        ];

        foreach ($modules as [$key, $name, $cat, $isCore, $isBookable, $isAddon, $monthly, $yearly, $setup, $desc, $requires, $icon, $color, $sort]) {
            $module = $this->em->getRepository(Module::class)->findOneBy(['key' => $key]) ?? new Module();
            $module->setKey($key);
            $module->setName($name);
            $module->setShortDescription(mb_substr($desc, 0, 250));
            $module->setDescription($desc);
            $module->setCategory($cat);
            $module->setIsCore($isCore);
            $module->setIsBookable($isBookable);
            $module->setIsAddon($isAddon);
            $module->setIsActive(true);
            $module->setIsPublic(true);
            $module->setMonthlyPriceNet($monthly);
            $module->setYearlyPriceNet($yearly);
            $module->setSetupFeeNet($setup);
            $module->setRequiresModuleKeys($requires);
            $module->setIcon($icon);
            $module->setColor($color);
            $module->setSortOrder($sort);

            $this->em->persist($module);
            $io->text(sprintf('  • %-25s %s €/Monat', $key, $monthly));
        }
    }

    private function seedAddons(SymfonyStyle $io): void
    {
        $addons = [
            ['extra_user', 'Zusätzlicher Benutzer', AddonBillingType::QuantityBased, 'Benutzer',
             '9.00', '90.00', null, null, true, 0, null, null, 1],

            ['extra_api_requests', 'Zusätzliche API-Aufrufe', AddonBillingType::QuantityBased, '10.000 API-Aufrufe',
             '19.00', null, null, null, true, 0, null, ['vehicle_api'], 2],

            ['extra_widget_domain', 'Zusätzliche Widget-Domain', AddonBillingType::QuantityBased, 'Domain',
             '15.00', null, null, null, true, 0, null, ['website_widget'], 3],

            ['extra_storage', 'Zusätzlicher Speicher', AddonBillingType::QuantityBased, '10 GB',
             '9.00', null, null, null, true, 0, null, ['file_upload'], 4],

            ['white_label', 'White Label', AddonBillingType::Monthly, null,
             '99.00', null, null, '299.00', false, 0, null, ['website_widget'], 10],

            ['premium_support', 'Premium Support', AddonBillingType::Monthly, null,
             '99.00', null, null, null, false, 0, null, null, 20],

            ['setup_service', 'Setup & Onboarding', AddonBillingType::OneTime, null,
             null, null, '499.00', null, false, 0, null, null, 30],
        ];

        foreach ($addons as [$key, $name, $type, $unit, $monthly, $yearly, $oneTime, $setup, $isQty, $included, $maxQty, $requires, $sort]) {
            $addon = $this->em->getRepository(PlatformAddon::class)->findOneBy(['addonKey' => $key]) ?? new PlatformAddon();
            $addon->setAddonKey($key);
            $addon->setName($name);
            $addon->setBillingType($type);
            $addon->setUnitName($unit);
            $addon->setMonthlyPriceNet($monthly);
            $addon->setYearlyPriceNet($yearly);
            $addon->setOneTimePriceNet($oneTime);
            $addon->setSetupFeeNet($setup);
            $addon->setIsQuantityBased($isQty);
            $addon->setIncludedQuantity($included);
            $addon->setMaxQuantity($maxQty);
            $addon->setRequiresModuleKeys($requires);
            $addon->setIsActive(true);
            $addon->setSortOrder($sort);

            $this->em->persist($addon);
            $io->text(sprintf('  • %-25s %s', $key, $type->label()));
        }
    }

    private function seedPlans(SymfonyStyle $io): void
    {
        $plans = [
            ['starter', 'Starter', '79.00', '790.00', '0.00', false, false,
             'Für kleine Anbieter — Leads, Kunden, Fahrzeuge, Angebote und eigene Services.',
             ['crm_core', 'catalog'],
             [],
             ['users' => 1, 'leadsPerMonth' => 100, 'vehicles' => 250, 'quotesPerMonth' => 50, 'storageGb' => 1, 'widgetDomains' => 0, 'apiRequestsPerMonth' => 0],
             1],

            ['professional', 'Professional', '149.00', '1490.00', '99.00', true, true,
             'Für wachsende Werkstätten — inklusive Rechnungen, Kommunikation und Fahrzeugdaten-API.',
             ['crm_core', 'catalog', 'billing', 'communication', 'vehicle_api'],
             [],
             ['users' => 3, 'leadsPerMonth' => 500, 'vehicles' => 1000, 'quotesPerMonth' => 250, 'invoicesPerMonth' => 250, 'apiRequestsPerMonth' => 10000, 'storageGb' => 5, 'widgetDomains' => 0],
             2],

            ['business', 'Business', '299.00', '2990.00', '199.00', true, false,
             'Für etablierte Betriebe — alle Vertriebs- und Kommunikationstools inkl. Widget, Zahlungen und Analytics.',
             ['crm_core', 'catalog', 'billing', 'communication', 'vehicle_api', 'website_widget', 'payments', 'analytics'],
             ['extra_widget_domain' => 1],
             ['users' => 8, 'leadsPerMonth' => 2000, 'vehicles' => 5000, 'quotesPerMonth' => 1000, 'invoicesPerMonth' => 1000, 'apiRequestsPerMonth' => 50000, 'storageGb' => 25, 'widgetDomains' => 1],
             3],

            ['enterprise', 'Enterprise', null, null, null, false, false,
             'Individuelle SaaS-Lösung mit allen Modulen, Partnerportal und maßgeschneiderten Limits.',
             ['crm_core', 'catalog', 'billing', 'communication', 'vehicle_api', 'website_widget', 'payments', 'analytics', 'file_upload', 'partner_portal'],
             [],
             ['users' => 'custom', 'leadsPerMonth' => 'custom', 'apiRequestsPerMonth' => 'custom', 'storageGb' => 'custom', 'widgetDomains' => 'custom'],
             4],
        ];

        foreach ($plans as [$key, $name, $monthly, $yearly, $setup, $isPublic, $isPopular, $desc, $modules, $addons, $limits, $sort]) {
            $plan = $this->em->getRepository(SubscriptionPlan::class)->findOneBy(['key' => $key]) ?? new SubscriptionPlan();
            $plan->setKey($key);
            $plan->setName($name);
            $plan->setDescription($desc);
            $plan->setMonthlyPriceNet($monthly);
            $plan->setYearlyPriceNet($yearly);
            $plan->setSetupFeeNet($setup);
            $plan->setIncludedModuleKeys($modules);
            $plan->setIncludedAddonKeys($addons);
            $plan->setLimitsJson($limits);
            $plan->setIsPublic($isPublic);
            $plan->setIsPopular($isPopular);
            $plan->setIsCustom($monthly === null);
            $plan->setIsActive(true);
            $plan->setSortOrder($sort);

            $this->em->persist($plan);
            $io->text(sprintf('  • %-15s %s', $key, $monthly === null ? 'individuell' : $monthly . ' €/Monat'));
        }
    }
}

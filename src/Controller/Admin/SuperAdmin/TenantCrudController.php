<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\Billing\InvoiceIntegration;
use App\Entity\Core\Module;
use App\Entity\Core\Tenant;
use App\Entity\Core\TenantModule;
use App\Entity\Core\User;
use App\Entity\CRM\Customer;
use App\Entity\CRM\Lead;
use App\Entity\Catalog\CatalogItem;
use App\Enum\InvoiceProvider;
use App\Enum\TenantModuleSource;
use App\Service\Billing\LexofficeApiClient;
use App\Service\I18n\LanguageOptionsService;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Process\Process;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class TenantCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly KernelInterface $kernel,
        private readonly LexofficeApiClient $lexofficeApiClient,
        private readonly LanguageOptionsService $languageOptions,
    ) {}

    public static function getEntityFqcn(): string
    {
        return Tenant::class;
    }

    public function configureActions(Actions $actions): Actions
    {
        $manageModules = Action::new('manageModules', 'Module verwalten', 'fa fa-puzzle-piece')
            ->linkToCrudAction('manageModules')
            ->addCssClass('btn btn-primary btn-sm');

        $createExampleTenant = Action::new('createExampleTenant', 'Beispiel-Tenant anlegen', 'fa fa-building')
            ->linkToCrudAction('createExampleTenant')
            ->createAsGlobalAction()
            ->addCssClass('btn btn-success');

        $seedDemoData = Action::new('seedDemoData', 'Demo-Testdaten einfügen', 'fa fa-database')
            ->linkToCrudAction('seedDemoData')
            ->createAsGlobalAction()
            ->addCssClass('btn btn-warning');

        $manageLexoffice = Action::new('manageLexoffice', 'Lexoffice Zuordnung', 'fa fa-plug')
            ->linkToCrudAction('manageLexoffice')
            ->addCssClass('btn btn-info btn-sm');

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $createExampleTenant)
            ->add(Crud::PAGE_INDEX, $seedDemoData)
            ->add(Crud::PAGE_DETAIL, $manageLexoffice)
            ->add(Crud::PAGE_INDEX, $manageLexoffice)
            ->add(Crud::PAGE_DETAIL, $manageModules)
            ->add(Crud::PAGE_INDEX, $manageModules);
    }

    public function configureFields(string $pageName): iterable
    {
        // Index columns
        yield TextField::new('name', 'Name');
        yield TextField::new('companyName', 'Firma');
        yield TextField::new('city', 'Stadt');
        yield TextField::new('country', 'Land');
        yield EmailField::new('email', 'E-Mail');
        yield TextField::new('phone', 'Telefon');
        yield BooleanField::new('isActive', 'Aktiv');

        // Form sections
        yield FormField::addFieldset('Allgemein')->onlyOnForms();
        yield TextField::new('name', 'Name')->onlyOnForms();
        yield TextField::new('slug', 'Slug')->onlyOnForms();
        yield TextField::new('companyName', 'Firmenname')->onlyOnForms();
        yield TextField::new('legalName', 'Rechtsname')->onlyOnForms();
        yield TextField::new('tradeName', 'Handelsname')->onlyOnForms();
        yield BooleanField::new('isActive', 'Aktiv')->onlyOnForms();

        yield FormField::addFieldset('Ansprechpartner')->onlyOnForms();
        yield TextField::new('contactPersonFirstName', 'Vorname AP')->onlyOnForms();
        yield TextField::new('contactPersonLastName', 'Nachname AP')->onlyOnForms();
        yield TextField::new('contactPersonPosition', 'Position AP')->onlyOnForms();
        yield EmailField::new('email', 'E-Mail')->onlyOnForms();
        yield TextField::new('phone', 'Telefon')->onlyOnForms();
        yield TextField::new('mobile', 'Mobil')->onlyOnForms();
        yield UrlField::new('website', 'Website')->onlyOnForms();

        yield FormField::addFieldset('Adresse')->onlyOnForms();
        yield TextField::new('street', 'Straße')->onlyOnForms();
        yield TextField::new('houseNumber', 'Hausnr.')->onlyOnForms();
        yield TextField::new('addressLine2', 'Adresszusatz')->onlyOnForms();
        yield TextField::new('postalCode', 'PLZ')->onlyOnForms();
        yield TextField::new('city', 'Stadt')->onlyOnForms();
        yield TextField::new('state', 'Bundesland')->onlyOnForms();
        yield TextField::new('country', 'Land')->onlyOnForms();

        yield FormField::addFieldset('Steuerdaten')->onlyOnForms();
        yield TextField::new('taxNumber', 'Steuernummer')->onlyOnForms();
        yield TextField::new('vatId', 'USt-IdNr.')->onlyOnForms();
        yield TextField::new('commercialRegister', 'Handelsregister')->onlyOnForms();
        yield TextField::new('commercialRegisterNumber', 'HRB-Nummer')->onlyOnForms();
        yield BooleanField::new('isVatEnabled', 'MwSt. aktiv')->onlyOnForms();
        yield TextField::new('defaultVatRate', 'MwSt.-Satz (%)')->onlyOnForms();

        yield FormField::addFieldset('Rechnung')->onlyOnForms();
        $localeChoices = $this->languageOptions->getLocaleChoices(false);
        yield TextField::new('defaultCurrency', 'Währung')->onlyOnForms();
        yield ChoiceField::new('defaultLocale', 'Standardsprache')
            ->setChoices($localeChoices)
            ->onlyOnForms();
        yield ChoiceField::new('enabledLocales', 'Aktive Sprachen')
            ->setChoices($localeChoices)
            ->allowMultipleChoices()
            ->renderExpanded(false)
            ->onlyOnForms();
        yield ChoiceField::new('fallbackLocale', 'Fallback-Sprache')
            ->setChoices($localeChoices)
            ->onlyOnForms();
        yield TextField::new('timezone', 'Zeitzone')->onlyOnForms();
        yield TextField::new('taxProfile', 'Steuerprofil')->onlyOnForms()->setRequired(false);
        yield EmailField::new('invoiceEmail', 'Rechnungs-E-Mail')->onlyOnForms();
        yield EmailField::new('supportEmail', 'Support-E-Mail')->onlyOnForms()->setRequired(false);
        yield EmailField::new('notificationEmail', 'Benachrichtigungs-E-Mail')->onlyOnForms()->setRequired(false);
        yield TextField::new('invoicePrefix', 'Rechnungspräfix')->onlyOnForms();
        yield IntegerField::new('defaultPaymentDueDays', 'Zahlungsziel (Tage)')->onlyOnForms();
        yield TextareaField::new('invoicePaymentTerms', 'Zahlungsbedingungen')->onlyOnForms();
        yield TextareaField::new('invoiceFooterText', 'Rechnungs-Fußtext')->onlyOnForms();

        yield FormField::addFieldset('Bankdaten')->onlyOnForms();
        yield TextField::new('accountHolder', 'Kontoinhaber')->onlyOnForms();
        yield TextField::new('bankName', 'Bank')->onlyOnForms();
        yield TextField::new('iban', 'IBAN')->onlyOnForms();
        yield TextField::new('bic', 'BIC')->onlyOnForms();

        yield FormField::addFieldset('Branding')->onlyOnForms();
        yield TextField::new('logoPath', 'Logo-Pfad')->onlyOnForms()->setRequired(false);
        yield TextField::new('primaryColor', 'Primärfarbe')->onlyOnForms()->setRequired(false);
        yield TextField::new('secondaryColor', 'Sekundärfarbe')->onlyOnForms()->setRequired(false);

        yield FormField::addFieldset('System')->onlyOnForms();
        yield DateTimeField::new('createdAt', 'Erstellt')->onlyOnForms()->setFormTypeOption('disabled', true);
        yield DateTimeField::new('updatedAt', 'Aktualisiert')->onlyOnForms()->setFormTypeOption('disabled', true);
    }

    #[AdminRoute(path: '/manage-lexoffice', name: 'manage_lexoffice')]
    public function manageLexoffice(AdminContext $context): Response
    {
        /** @var Tenant $tenant */
        $tenant = $context->getEntity()->getInstance();
        $request = $context->getRequest();

        $integration = $this->em->getRepository(InvoiceIntegration::class)->findOneBy([
            'tenant' => $tenant,
            'provider' => InvoiceProvider::Lexoffice,
        ]);

        if (!$integration instanceof InvoiceIntegration) {
            $integration = new InvoiceIntegration();
            $integration->setTenant($tenant);
            $integration->setProvider(InvoiceProvider::Lexoffice);
            $integration->setStatus('inactive');
            $this->em->persist($integration);
            $this->em->flush();
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('superadmin_manage_lexoffice_' . $tenant->getId(), (string) $request->request->get('_token'))) {
                $this->addFlash('danger', 'Ungültiges CSRF-Token.');

                return $this->redirect($request->getUri());
            }

            $apiKey = trim((string) $request->request->get('apiKey', ''));
            $active = $request->request->getBoolean('isActive');
            $testConnection = $request->request->getBoolean('testConnection');

            if ($apiKey !== '') {
                $integration->setEncryptedCredentials(json_encode(['apiKey' => $apiKey], JSON_THROW_ON_ERROR));
            }

            $integration->setStatus($active ? 'active' : 'inactive');
            $integration->setSettingsJson([
                'syncContacts' => true,
                'syncInvoices' => true,
            ]);

            $lexofficeModule = $this->em->getRepository(Module::class)->findOneBy(['key' => 'lexoffice_integration']);
            if ($lexofficeModule instanceof Module) {
                $tenantModule = $this->em->getRepository(TenantModule::class)->findOneBy([
                    'tenant' => $tenant,
                    'module' => $lexofficeModule,
                ]);

                if (!$tenantModule instanceof TenantModule) {
                    $tenantModule = (new TenantModule())
                        ->setTenant($tenant)
                        ->setModule($lexofficeModule);
                    $this->em->persist($tenantModule);
                }

                $tenantModule
                    ->setIsEnabled($active)
                    ->setSource(TenantModuleSource::Addon)
                    ->setIsPaidAddon(true)
                    ->setIsIncludedInPlan(false)
                    ->setMonthlyPriceNet($lexofficeModule->getMonthlyPriceNet())
                    ->setYearlyPriceNet($lexofficeModule->getYearlyPriceNet())
                    ->setSetupFeeNet($lexofficeModule->getSetupFeeNet())
                    ->setCurrency($lexofficeModule->getCurrency());
            }

            if ($testConnection) {
                $credentials = json_decode((string) $integration->getEncryptedCredentials(), true);
                $key = is_array($credentials) ? trim((string) ($credentials['apiKey'] ?? '')) : '';

                if ($key === '') {
                    $integration->setLastErrorAt(new \DateTimeImmutable());
                    $integration->setLastErrorMessage('Kein API-Key gesetzt.');
                    $this->addFlash('danger', 'Kein API-Key gesetzt.');
                } else {
                    $result = $this->lexofficeApiClient->request('GET', '/v1/profile', $key);
                    if (($result['ok'] ?? false) === true) {
                        $integration->setLastSuccessAt(new \DateTimeImmutable());
                        $integration->setLastErrorAt(null);
                        $integration->setLastErrorMessage(null);
                        $this->addFlash('success', 'Lexoffice-Verbindung erfolgreich getestet.');
                    } else {
                        $integration->setLastErrorAt(new \DateTimeImmutable());
                        $integration->setLastErrorMessage('Verbindungstest fehlgeschlagen.');
                        $this->addFlash('danger', 'Lexoffice-Verbindungstest fehlgeschlagen.');
                    }
                }
            }

            $this->em->flush();
            $this->addFlash('success', 'Lexoffice-Zuordnung gespeichert.');

            return $this->redirect($request->getUri());
        }

        $maskedKey = '';
        $credentials = json_decode((string) $integration->getEncryptedCredentials(), true);
        if (is_array($credentials) && !empty($credentials['apiKey'])) {
            $raw = (string) $credentials['apiKey'];
            $maskedKey = strlen($raw) <= 8 ? '********' : substr($raw, 0, 4) . str_repeat('*', max(0, strlen($raw) - 8)) . substr($raw, -4);
        }

        return $this->render('admin/superadmin/tenant_lexoffice.html.twig', [
            'tenant' => $tenant,
            'integration' => $integration,
            'maskedApiKey' => $maskedKey,
            'back_url' => $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::DETAIL)
                ->setEntityId($tenant->getId())
                ->generateUrl(),
        ]);
    }

    #[AdminRoute(path: '/manage-modules', name: 'manage_modules')]
    public function manageModules(AdminContext $context): Response
    {
        /** @var Tenant $tenant */
        $tenant = $context->getEntity()->getInstance();
        $request = $context->getRequest();

        $allModules = $this->em->getRepository(Module::class)->findBy([], ['name' => 'ASC']);

        $activeMap = [];
        foreach ($tenant->getTenantModules() as $tm) {
            if ($tm->getModule()) {
                $activeMap[$tm->getModule()->getId()] = $tm;
            }
        }

        if ($request->isMethod('POST')) {
            $selectedIds = $request->request->all('modules') ?? [];

            foreach ($allModules as $module) {
                $isSelected = in_array((string) $module->getId(), $selectedIds, true)
                    || $module->isCoreModule();

                $existing = $activeMap[$module->getId()] ?? null;

                if ($isSelected && $existing === null) {
                    $tm = new TenantModule();
                    $tm->setTenant($tenant);
                    $tm->setModule($module);
                    $tm->setIsEnabled(true);
                    $this->em->persist($tm);
                } elseif ($isSelected && $existing !== null) {
                    $existing->setIsEnabled(true);
                } elseif (!$isSelected && $existing !== null) {
                    $this->em->remove($existing);
                }
            }

            $this->em->flush();
            $this->addFlash('success', 'Module für "' . $tenant->getName() . '" wurden aktualisiert.');

            return $this->redirect(
                $this->adminUrlGenerator
                    ->setController(self::class)
                    ->setAction(Action::DETAIL)
                    ->setEntityId($tenant->getId())
                    ->generateUrl()
            );
        }

        return $this->render('admin/superadmin/tenant_modules.html.twig', [
            'tenant'     => $tenant,
            'modules'    => $allModules,
            'active_map' => $activeMap,
            'back_url'   => $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::DETAIL)
                ->setEntityId($tenant->getId())
                ->generateUrl(),
        ]);
    }

    #[AdminRoute(path: '/create-example-tenant', name: 'create_example_tenant')]
    public function createExampleTenant(): Response
    {
        $baseSlug = 'beispiel-tenant';
        $slug = $baseSlug;
        $suffix = 1;

        while ($this->em->getRepository(Tenant::class)->findOneBy(['slug' => $slug]) instanceof Tenant) {
            ++$suffix;
            $slug = sprintf('%s-%d', $baseSlug, $suffix);
        }

        $tenant = (new Tenant())
            ->setName('Beispiel Tenant ' . $suffix)
            ->setSlug($slug)
            ->setCompanyName('Beispiel Werkstatt GmbH')
            ->setLegalName('Beispiel Werkstatt GmbH')
            ->setTradeName('Beispiel Performance')
            ->setContactPersonFirstName('Demo')
            ->setContactPersonLastName('Admin')
            ->setContactPersonPosition('Inhaber')
            ->setEmail(sprintf('info+%s@example.com', $slug))
            ->setPhone('+49 000 000000')
            ->setCity('Berlin')
            ->setCountry('DE')
            ->setDefaultLocale('de')
            ->setEnabledLocales(['de', 'en'])
            ->setFallbackLocale('de')
            ->setInvoiceEmail(sprintf('rechnung+%s@example.com', $slug))
            ->setIsActive(true);
        $this->em->persist($tenant);

        $tenantAdmin = (new User())
            ->setTenant($tenant)
            ->setEmail(sprintf('%s-admin@example.com', $slug))
            ->setFirstName('Demo')
            ->setLastName('Admin')
            ->setRoles([User::ROLE_TENANT_ADMIN])
            ->setLocale('de_DE')
            ->setTimezone('Europe/Berlin')
            ->setIsActive(true);
        $tenantAdmin->setPassword($this->passwordHasher->hashPassword($tenantAdmin, 'demo1234'));
        $this->em->persist($tenantAdmin);

        $this->em->flush();

        $this->addFlash('success', sprintf(
            'Beispiel-Tenant "%s" wurde angelegt. Login: %s / demo1234',
            $tenant->getName(),
            $tenantAdmin->getEmail()
        ));

        return $this->redirect(
            $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Crud::PAGE_INDEX)
                ->generateUrl()
        );
    }

    #[AdminRoute(path: '/seed-demo-data', name: 'seed_demo_data')]
    public function seedDemoData(): Response
    {
        $demoTenant = $this->em->getRepository(Tenant::class)->findOneBy(['slug' => 'demo']);
        if ($demoTenant instanceof Tenant) {
            $alreadySeeded = $this->em->getRepository(Customer::class)->count(['tenant' => $demoTenant]) > 0
                || $this->em->getRepository(CatalogItem::class)->count(['tenant' => $demoTenant]) > 0
                || $this->em->getRepository(Lead::class)->count(['tenant' => $demoTenant]) > 0;

            if ($alreadySeeded) {
                $this->addFlash('info', 'Demo-Testdaten sind bereits vorhanden. Seed wird nur einmal ausgeführt.');
                return $this->redirect(
                    $this->adminUrlGenerator
                        ->setController(self::class)
                        ->setAction(Crud::PAGE_INDEX)
                        ->generateUrl()
                );
            }
        }

        $process = new Process([
            PHP_BINARY,
            'bin/console',
            'doctrine:fixtures:load',
            '--append',
            '--group=demo',
            '--no-interaction',
        ], $this->kernel->getProjectDir());
        $process->setTimeout(300);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->addFlash('danger', 'Demo-Testdaten konnten nicht importiert werden: ' . trim($process->getErrorOutput() ?: $process->getOutput()));
        } else {
            $this->addFlash('success', 'Demo-Testdaten wurden erfolgreich importiert.');
        }

        return $this->redirect(
            $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Crud::PAGE_INDEX)
                ->generateUrl()
        );
    }
}

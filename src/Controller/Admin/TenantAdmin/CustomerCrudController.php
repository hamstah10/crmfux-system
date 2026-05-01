<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\CRM\Customer;
use App\Service\Billing\LexofficeCustomerSyncService;
use App\Service\I18n\LanguageOptionsService;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface as DoctrineEntityManagerInterface;

class CustomerCrudController extends AbstractTenantCrudController
{
    public function __construct(
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly LexofficeCustomerSyncService $lexofficeCustomerSyncService,
        private readonly EntityManagerInterface $em,
        private readonly LanguageOptionsService $languageOptions,
    ) {}

    public static function getEntityFqcn(): string
    {
        return Customer::class;
    }

    public function updateEntity(DoctrineEntityManagerInterface $entityManager, $entityInstance): void
    {
        parent::updateEntity($entityManager, $entityInstance);

        if (!$entityInstance instanceof Customer) {
            return;
        }

        // Nach jeder Kundenänderung: falls Lexoffice bereits verknüpft ist,
        // automatisch aktualisieren, damit Stammdaten synchron bleiben.
        if ($entityInstance->getLexofficeContactId()) {
            $result = $this->lexofficeCustomerSyncService->syncCustomer($entityInstance);
            if (($result['ok'] ?? false) === true) {
                $this->addFlash('success', 'Kunde wurde nach dem Speichern automatisch mit Lexoffice aktualisiert.');
            } else {
                $this->addFlash('warning', 'Kunde gespeichert, aber Lexoffice-Update fehlgeschlagen: ' . ($result['message'] ?? 'Unbekannter Fehler'));
            }
        }
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setEntityLabelInSingular('Kunde')
            ->setEntityLabelInPlural('Kunden');
    }

    public function configureActions(Actions $actions): Actions
    {
        $newAppointment = Action::new('newAppointment', 'Termin anlegen', 'fa fa-calendar-plus')
            ->linkToCrudAction('newAppointmentForCustomer')
            ->addCssClass('btn btn-outline-primary btn-sm');

        $syncLexoffice = Action::new('syncLexofficeCustomer', 'Lexoffice Sync', 'fa fa-plug')
            ->linkToCrudAction('syncLexofficeCustomer')
            ->addCssClass('btn btn-outline-warning btn-sm');

        $syncAllLexoffice = Action::new('syncAllLexofficeCustomers', 'Alle Kunden zu Lexoffice syncen', 'fa fa-cloud-upload-alt')
            ->linkToCrudAction('syncAllLexofficeCustomers')
            ->createAsGlobalAction()
            ->addCssClass('btn btn-warning');

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, $newAppointment)
            ->add(Crud::PAGE_DETAIL, $syncLexoffice)
            ->add(Crud::PAGE_INDEX, $syncLexoffice)
            ->add(Crud::PAGE_INDEX, $syncAllLexoffice);
    }

    public function configureFields(string $pageName): iterable
    {
        // Index
        yield TextField::new('customerNumber', 'Kundennr.')->onlyOnIndex();
        yield TextField::new('displayName', 'Name/Firma')->onlyOnIndex();
        yield ChoiceField::new('customerType', 'Typ')
            ->setChoices([
                'Privat' => 'private',
                'Geschäft' => 'business',
                'Händler' => 'dealer',
                'Partner' => 'partner',
            ])
            ->renderAsBadges()
            ->onlyOnIndex();
        yield EmailField::new('email', 'E-Mail')->onlyOnIndex();
        yield TextField::new('phone', 'Telefon')->onlyOnIndex();
        yield TextField::new('lexofficeSyncStatusLabel', 'Lexoffice')->onlyOnIndex();
        yield TextField::new('lexofficeCustomerNumber', 'Lexoffice Kundennr.')->onlyOnIndex();
        yield TextField::new('city', 'Stadt')->onlyOnIndex();
        yield TextField::new('country', 'Land')->onlyOnIndex();

        // Form panels
        yield FormField::addFieldset('Allgemein')->onlyOnForms();
        yield TextField::new('customerNumber', 'Kundennr.')->onlyOnForms();
        yield ChoiceField::new('customerType', 'Kundentyp')
            ->setChoices([
                'Privat' => 'private',
                'Geschäft' => 'business',
                'Händler' => 'dealer',
                'Partner' => 'partner',
            ])
            ->onlyOnForms();
        yield ChoiceField::new('salutation', 'Anrede')
            ->setChoices(['Herr' => 'mr', 'Frau' => 'mrs', 'Divers' => 'diverse', 'Keine' => ''])
            ->setRequired(false)
            ->onlyOnForms();
        yield TextField::new('firstName', 'Vorname')->onlyOnForms();
        yield TextField::new('lastName', 'Nachname')->onlyOnForms();
        yield TextField::new('companyName', 'Firma')->onlyOnForms();
        yield TextField::new('contactPerson', 'Ansprechpartner')->onlyOnForms();

        yield FormField::addFieldset('Kontakt')->onlyOnForms();
        yield EmailField::new('email', 'E-Mail')->onlyOnForms();
        yield TextField::new('phone', 'Telefon')->onlyOnForms();
        yield TextField::new('mobile', 'Mobil')->onlyOnForms();
        yield ChoiceField::new('preferredContactMethod', 'Bevorzugter Kontakt')
            ->setChoices([
                'Telefon' => 'phone',
                'E-Mail' => 'email',
                'WhatsApp' => 'whatsapp',
                'SMS' => 'sms',
            ])
            ->setRequired(false)
            ->onlyOnForms();
        $localeChoices = $this->languageOptions->getLocaleChoices();
        yield ChoiceField::new('preferredLocale', 'Kundensprache')
            ->setChoices($localeChoices)
            ->setRequired(false)
            ->onlyOnForms();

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

        yield FormField::addFieldset('Notizen')->onlyOnForms();
        yield TextareaField::new('notes', 'Notizen')->onlyOnForms();

        // Detail
        yield AssociationField::new('vehicles', 'Fahrzeuge')
            ->onlyOnDetail()
            ->formatValue(fn($v) => count($v) . ' Fahrzeug(e)');
        yield TextField::new('lexofficeContactId', 'Lexoffice Kontakt-ID')
            ->onlyOnDetail()
            ->formatValue(fn($v) => $v ?: '—');
        yield TextField::new('lexofficeCustomerNumber', 'Lexoffice Kundennummer')
            ->onlyOnDetail()
            ->formatValue(fn($v) => $v ?: '—');
    }

    #[AdminRoute(path: '/new-appointment', name: 'new_appointment')]
    public function newAppointmentForCustomer(Request $request, ?AdminContext $context = null): \Symfony\Component\HttpFoundation\Response
    {
        $customer = null;
        if ($context !== null && $context->getEntity() !== null) {
            $entity = $context->getEntity()->getInstance();
            if ($entity instanceof Customer) {
                $customer = $entity;
            }
        }

        if (!$customer instanceof Customer) {
            $entityId = (string)($request->query->get('entityId') ?? $request->request->get('entityId') ?? '');
            if ($entityId !== '') {
                $found = $this->em->getRepository(Customer::class)->find($entityId);
                if ($found instanceof Customer) {
                    $customer = $found;
                }
            }
        }

        if (!$customer instanceof Customer) {
            $this->addFlash('danger', 'Kunde konnte nicht ermittelt werden (kein gültiger CRUD-Kontext).');
            return $this->redirect($this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::INDEX)
                ->generateUrl());
        }

        $url = $this->adminUrlGenerator
            ->setController(AppointmentCrudController::class)
            ->setAction(Action::NEW)
            ->set('customer', (string) $customer->getId())
            ->generateUrl();

        return $this->redirect($url);
    }

    #[AdminRoute(path: '/sync-lexoffice', name: 'sync_lexoffice')]
    public function syncLexofficeCustomer(Request $request, ?AdminContext $context = null): \Symfony\Component\HttpFoundation\Response
    {
        $customer = null;
        if ($context !== null && $context->getEntity() !== null) {
            $entity = $context->getEntity()->getInstance();
            if ($entity instanceof Customer) {
                $customer = $entity;
            }
        }

        if (!$customer instanceof Customer) {
            $entityId = (string)($request->query->get('entityId') ?? $request->request->get('entityId') ?? '');
            if ($entityId !== '') {
                $found = $this->em->getRepository(Customer::class)->find($entityId);
                if ($found instanceof Customer) {
                    $customer = $found;
                }
            }
        }

        if (!$customer instanceof Customer) {
            $this->addFlash('danger', 'Kunde konnte nicht ermittelt werden (kein gültiger CRUD-Kontext).');
            return $this->redirect($this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::INDEX)
                ->generateUrl());
        }

        $result = $this->lexofficeCustomerSyncService->syncCustomer($customer);

        if (($result['ok'] ?? false) === true) {
            $this->addFlash('success', 'Kunde mit Lexoffice synchronisiert. Kontakt-ID: ' . ($result['externalContactId'] ?? '-'));
        } else {
            $this->addFlash('danger', 'Lexoffice Kunden-Sync fehlgeschlagen: ' . ($result['message'] ?? 'Unbekannter Fehler'));
        }

        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId((string)$customer->getId())
            ->generateUrl());
    }

    #[AdminRoute(path: '/sync-lexoffice-all', name: 'sync_lexoffice_all')]
    public function syncAllLexofficeCustomers(): \Symfony\Component\HttpFoundation\Response
    {
        $tenant = $this->tenantContext->requireTenant();
        $customers = $this->em->getRepository(Customer::class)->findBy(['tenant' => $tenant], ['createdAt' => 'DESC']);

        $ok = 0;
        $failed = 0;
        $failExamples = [];
        foreach ($customers as $customer) {
            $result = $this->lexofficeCustomerSyncService->syncCustomer($customer);
            if (($result['ok'] ?? false) === true) {
                $ok++;
            } else {
                $failed++;
                if (count($failExamples) < 5) {
                    $failExamples[] = sprintf(
                        '%s: %s',
                        $customer->getDisplayName() ?: (string)$customer->getId(),
                        (string)($result['message'] ?? 'Unbekannter Fehler')
                    );
                }
            }
            usleep(250000); // kleine Drosselung gegen API-Rate-Limits
        }

        if ($failed > 0) {
            $this->addFlash('warning', sprintf('Bulk-Sync abgeschlossen: %d erfolgreich, %d fehlgeschlagen.', $ok, $failed));
            if ($failExamples !== []) {
                $this->addFlash('danger', 'Beispiel-Fehler: ' . implode(' | ', $failExamples));
            }
        } else {
            $this->addFlash('success', sprintf('Bulk-Sync abgeschlossen: %d Kunden erfolgreich synchronisiert.', $ok));
        }

        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->generateUrl());
    }

}

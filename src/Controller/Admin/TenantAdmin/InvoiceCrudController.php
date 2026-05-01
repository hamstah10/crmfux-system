<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Billing\Invoice;
use App\Entity\Catalog\CatalogItem;
use App\Enum\InvoiceProvider;
use App\Enum\InvoiceStatus;
use App\Enum\InvoiceSyncStatus;
use App\Enum\PaymentStatus;
use App\Service\Billing\InvoicePdfService;
use App\Service\Billing\InvoiceService;
use App\Service\Billing\LexofficeInvoiceSyncService;
use App\Service\Billing\PaymentService;
use App\Service\Catalog\CatalogItemMapperService;
use App\Service\I18n\LanguageOptionsService;
use App\Service\Tenant\TenantContext;
use App\Service\Tenant\TenantModuleChecker;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

class InvoiceCrudController extends AbstractTenantCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly InvoiceService $invoiceService,
        private readonly InvoicePdfService $pdfService,
        private readonly PaymentService $paymentService,
        private readonly LexofficeInvoiceSyncService $lexofficeSyncService,
        private readonly CatalogItemMapperService $catalogItemMapperService,
        private readonly TenantContext $tenantCtx,
        private readonly TenantModuleChecker $moduleChecker,
        private readonly LanguageOptionsService $languageOptions,
    ) {}

    public static function getEntityFqcn(): string
    {
        return Invoice::class;
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof Invoice) {
            $locale = trim((string) $entityInstance->getInvoiceLocale());
            if ($locale === '' || $locale === 'de_DE') {
                $locale = $entityInstance->getCustomer()?->getPreferredLocale()
                    ?? $entityInstance->getTenant()?->getDefaultLocale()
                    ?? 'de';
            }
            $entityInstance->setInvoiceLocale(substr($locale, 0, 10));
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setEntityLabelInSingular('Rechnung')
            ->setEntityLabelInPlural('Rechnungen');
    }

    public function configureActions(Actions $actions): Actions
    {
        $finaliseAction = Action::new('finaliseInvoice', 'Finalisieren', 'fa fa-lock')
            ->linkToCrudAction('finaliseInvoice')
            ->displayIf(fn(Invoice $i) => $i->getStatus() === InvoiceStatus::Draft)
            ->addCssClass('btn btn-primary btn-sm');

        $markSentAction = Action::new('markSent', 'Versendet', 'fa fa-paper-plane')
            ->linkToCrudAction('markSent')
            ->displayIf(fn(Invoice $i) => $i->getStatus() === InvoiceStatus::Created)
            ->addCssClass('btn btn-info btn-sm');

        $markPaidAction = Action::new('markPaid', 'Bezahlt', 'fa fa-euro-sign')
            ->linkToCrudAction('markPaid')
            ->displayIf(fn(Invoice $i) => !in_array($i->getStatus(), [InvoiceStatus::Paid, InvoiceStatus::Cancelled]))
            ->addCssClass('btn btn-success btn-sm');

        $cancelAction = Action::new('cancelInvoice', 'Stornieren', 'fa fa-ban')
            ->linkToCrudAction('cancelInvoice')
            ->displayIf(fn(Invoice $i) => !in_array($i->getStatus(), [InvoiceStatus::Paid, InvoiceStatus::Cancelled]))
            ->addCssClass('btn btn-danger btn-sm');

        $downloadPdfAction = Action::new('downloadPdf', 'PDF', 'fa fa-file-pdf')
            ->linkToCrudAction('downloadPdf')
            ->addCssClass('btn btn-outline-secondary btn-sm');

        $createPaymentLinkAction = Action::new('createPaymentLink', 'Zahlungslink', 'fa fa-link')
            ->linkToCrudAction('createPaymentLink')
            ->displayIf(fn(Invoice $i) => !in_array($i->getStatus(), [InvoiceStatus::Paid, InvoiceStatus::Cancelled]))
            ->addCssClass('btn btn-outline-primary btn-sm');

        $syncLexofficeAction = Action::new('syncLexoffice', 'Lexoffice Sync', 'fa fa-plug')
            ->linkToCrudAction('syncLexoffice')
            ->displayIf(fn(Invoice $i) => !in_array($i->getStatus(), [InvoiceStatus::Cancelled]))
            ->addCssClass('btn btn-outline-warning btn-sm');

        $addCatalogItemAction = Action::new('addCatalogItem', 'Produkt/Dienstleistung hinzufuegen', 'fa fa-plus')
            ->linkToCrudAction('addCatalogItem')
            ->addCssClass('btn btn-info btn-sm');

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, $finaliseAction)
            ->add(Crud::PAGE_DETAIL, $markSentAction)
            ->add(Crud::PAGE_DETAIL, $markPaidAction)
            ->add(Crud::PAGE_DETAIL, $cancelAction)
            ->add(Crud::PAGE_DETAIL, $downloadPdfAction)
            ->add(Crud::PAGE_DETAIL, $createPaymentLinkAction)
            ->add(Crud::PAGE_DETAIL, $syncLexofficeAction)
            ->add(Crud::PAGE_DETAIL, $addCatalogItemAction)
            ->add(Crud::PAGE_INDEX, $downloadPdfAction)
            ->add(Crud::PAGE_INDEX, $createPaymentLinkAction)
            ->add(Crud::PAGE_INDEX, $syncLexofficeAction);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('invoiceNumber', 'Rechnungsnr.')->onlyOnIndex();
        // Index: no setChoices → EasyAdmin auto-detects enumType from Doctrine metadata
        yield ChoiceField::new('status', 'Status')
            ->renderAsBadges([
                InvoiceStatus::Draft->value     => 'secondary',
                InvoiceStatus::Created->value   => 'primary',
                InvoiceStatus::Sent->value      => 'info',
                InvoiceStatus::Paid->value      => 'success',
                InvoiceStatus::Overdue->value   => 'warning',
                InvoiceStatus::Cancelled->value => 'danger',
                InvoiceStatus::Error->value     => 'danger',
            ])
            ->formatValue(fn(?InvoiceStatus $v) => $v?->label())
            ->onlyOnIndex();

        yield ChoiceField::new('paymentStatus', 'Zahlung')
            ->renderAsBadges([
                PaymentStatus::Open->value          => 'warning',
                PaymentStatus::DepositPaid->value   => 'info',
                PaymentStatus::PartiallyPaid->value => 'primary',
                PaymentStatus::Paid->value          => 'success',
                PaymentStatus::Cancelled->value     => 'danger',
                PaymentStatus::Refunded->value      => 'secondary',
            ])
            ->formatValue(fn(?PaymentStatus $v) => $v?->label())
            ->onlyOnIndex();
        yield AssociationField::new('customer', 'Kunde')->onlyOnIndex();
        yield AssociationField::new('vehicle', 'Fahrzeug')->onlyOnIndex();
        yield MoneyField::new('grossAmount', 'Brutto')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->onlyOnIndex();
        yield DateField::new('dueDate', 'Fällig am')->onlyOnIndex();
        yield TextField::new('invoiceLocale', 'Sprache')->onlyOnIndex();
        yield ChoiceField::new('provider', 'Provider')
            ->renderAsBadges()
            ->formatValue(fn(?InvoiceProvider $v) => $v?->label())
            ->onlyOnIndex();

        yield FormField::addFieldset('Allgemein')->onlyOnForms();
        $localeChoices = $this->languageOptions->getLocaleChoices();
        yield TextField::new('invoiceNumber', 'Rechnungsnummer')->onlyOnForms()->setRequired(false);
        yield ChoiceField::new('invoiceLocale', 'Dokumentensprache')
            ->setChoices($localeChoices)
            ->onlyOnForms();
        yield DateField::new('invoiceDate', 'Rechnungsdatum')->onlyOnForms();
        yield DateField::new('dueDate', 'Fällig am')->onlyOnForms();
        yield AssociationField::new('order', 'Auftrag')->onlyOnForms()->setRequired(false);
        yield AssociationField::new('quote', 'Angebot')->onlyOnForms()->setRequired(false);

        yield FormField::addFieldset('Kunde')->onlyOnForms();
        yield AssociationField::new('customer', 'Kunde')->onlyOnForms();
        yield TextField::new('customerNameSnapshot', 'Kundenname Snapshot')->onlyOnForms()->setRequired(false);
        yield TextField::new('customerEmailSnapshot', 'Kunden-E-Mail Snapshot')->onlyOnForms()->setRequired(false);
        yield TextareaField::new('customerAddressSnapshot', 'Kundenadresse Snapshot')->onlyOnForms()->setRequired(false);

        yield FormField::addFieldset('Händler-Snapshot')->onlyOnDetail();
        yield TextField::new('tenantCompanySnapshot.name', 'Firma')->onlyOnDetail();
        yield TextField::new('tenantAddressSnapshot.city', 'Stadt')->onlyOnDetail();

        yield FormField::addFieldset('Fahrzeug-Snapshot')->onlyOnDetail();
        yield AssociationField::new('vehicle', 'Fahrzeug')->onlyOnForms()->setRequired(false);
        yield TextField::new('vehicleSnapshot.model', 'Modell')->onlyOnDetail();

        yield FormField::addFieldset('Beträge')->onlyOnForms();
        yield TextField::new('currency', 'Währung')->onlyOnForms();
        yield MoneyField::new('netAmount', 'Netto')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->onlyOnForms();
        yield MoneyField::new('taxAmount', 'MwSt')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->onlyOnForms();
        yield MoneyField::new('grossAmount', 'Brutto')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->onlyOnForms();

        yield FormField::addFieldset('Zahlung')->onlyOnForms();
        yield ChoiceField::new('status', 'Status')
            ->setChoices(InvoiceStatus::cases())
            ->setFormTypeOption('choice_label', fn(InvoiceStatus $s) => $s->label())
            ->onlyOnForms();
        yield ChoiceField::new('paymentStatus', 'Zahlungsstatus')
            ->setChoices(PaymentStatus::cases())
            ->setFormTypeOption('choice_label', fn(PaymentStatus $s) => $s->label())
            ->onlyOnForms();
        yield DateTimeField::new('sentAt', 'Versendet am')->onlyOnForms();
        yield DateTimeField::new('paidAt', 'Bezahlt am')->onlyOnForms();
        yield DateTimeField::new('cancelledAt', 'Storniert am')->onlyOnForms();

        yield FormField::addFieldset('Provider / Sync')->onlyOnForms();
        yield ChoiceField::new('provider', 'Provider')
            ->setChoices(InvoiceProvider::cases())
            ->setFormTypeOption('choice_label', fn(InvoiceProvider $p) => $p->label())
            ->onlyOnForms();
        yield ChoiceField::new('syncStatus', 'Sync-Status')
            ->setChoices(InvoiceSyncStatus::cases())
            ->setFormTypeOption('choice_label', fn(InvoiceSyncStatus $s) => $s->label())
            ->onlyOnForms();

        yield FormField::addFieldset('PDF')->onlyOnForms();
        yield TextField::new('pdfPath', 'PDF Pfad')->onlyOnForms()->setRequired(false);
        yield TextareaField::new('notes', 'Hinweise')->onlyOnForms();
        yield TextareaField::new('termsText', 'AGB / Konditionen')->onlyOnForms();
        yield TextareaField::new('footerText', 'Fußtext')->onlyOnForms();
    }

    #[AdminRoute(path: '/finalise', name: 'finalise_invoice')]
    public function finaliseInvoice(AdminContext $context): Response
    {
        /** @var Invoice $invoice */
        $invoice = $context->getEntity()->getInstance();
        $this->invoiceService->finalise($invoice);

        $this->addFlash('success', 'Rechnung finalisiert: ' . $invoice->getInvoiceNumber());
        return $this->redirectToDetail($invoice);
    }

    #[AdminRoute(path: '/mark-sent', name: 'mark_invoice_sent')]
    public function markSent(AdminContext $context): Response
    {
        /** @var Invoice $invoice */
        $invoice = $context->getEntity()->getInstance();
        $this->invoiceService->markSent($invoice);

        $this->addFlash('success', 'Rechnung als versendet markiert.');
        return $this->redirectToDetail($invoice);
    }

    #[AdminRoute(path: '/mark-paid', name: 'mark_invoice_paid')]
    public function markPaid(AdminContext $context): Response
    {
        /** @var Invoice $invoice */
        $invoice = $context->getEntity()->getInstance();
        $this->invoiceService->markPaid($invoice);

        $this->addFlash('success', 'Zahlung erfasst.');
        return $this->redirectToDetail($invoice);
    }

    #[AdminRoute(path: '/cancel', name: 'cancel_invoice')]
    public function cancelInvoice(AdminContext $context): Response
    {
        /** @var Invoice $invoice */
        $invoice = $context->getEntity()->getInstance();
        $this->invoiceService->cancel($invoice);

        $this->addFlash('warning', 'Rechnung storniert.');
        return $this->redirectToDetail($invoice);
    }

    #[AdminRoute(path: '/pdf', name: 'invoice_pdf')]
    public function downloadPdf(AdminContext $context): Response
    {
        /** @var Invoice $invoice */
        $invoice = $context->getEntity()->getInstance();
        return $this->pdfService->pdfResponse($invoice);
    }

    #[AdminRoute(path: '/create-payment-link', name: 'invoice_create_payment_link')]
    public function createPaymentLink(AdminContext $context): Response
    {
        /** @var Invoice $invoice */
        $invoice = $context->getEntity()->getInstance();
        $payment = $this->paymentService->createForInvoice($invoice);
        $url = $this->generateUrl('public_payment_page', ['token' => $payment->getPublicToken()], \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL);
        $this->addFlash('success', 'Zahlungslink erstellt: ' . $url);
        return $this->redirectToDetail($invoice);
    }

    #[AdminRoute(path: '/sync-lexoffice', name: 'invoice_sync_lexoffice')]
    public function syncLexoffice(AdminContext $context): Response
    {
        /** @var Invoice $invoice */
        $invoice = $context->getEntity()->getInstance();
        $result = $this->lexofficeSyncService->syncInvoice($invoice);

        if (($result['ok'] ?? false) === true) {
            $this->addFlash('success', 'Lexoffice-Sync erfolgreich: Invoice-ID ' . ($result['externalInvoiceId'] ?? '-'));
        } else {
            $this->addFlash('danger', 'Lexoffice-Sync fehlgeschlagen: ' . ($result['message'] ?? 'Unbekannter Fehler'));
        }

        return $this->redirectToDetail($invoice);
    }

    #[AdminRoute(path: '/add-catalog-item', name: 'invoice_add_catalog_item')]
    public function addCatalogItem(AdminContext $context): Response
    {
        /** @var Invoice $invoice */
        $invoice = $context->getEntity()->getInstance();
        $tenant = $this->tenantCtx->requireTenant();

        if (!$this->moduleChecker->hasModule($tenant, 'catalog')) {
            $this->addFlash('warning', 'Das Katalog-Modul ist fuer diesen Mandanten nicht aktiv.');
            return $this->redirectToDetail($invoice);
        }

        $catalogItems = $this->em->getRepository(CatalogItem::class)->findBy([
            'tenant' => $tenant,
            'status' => CatalogItem::STATUS_ACTIVE,
        ], ['sortOrder' => 'ASC', 'name' => 'ASC']);

        $request = $context->getRequest();
        if ($request->isMethod('POST')) {
            $itemId = (int) $request->request->get('catalog_item_id', 0);
            $quantity = (float) $request->request->get('quantity', 1);
            $customPrice = trim((string) $request->request->get('custom_price', ''));

            $item = $this->em->getRepository(CatalogItem::class)->find($itemId);
            if (!$item instanceof CatalogItem || $item->getTenant()?->getId()->toRfc4122() !== $tenant->getId()->toRfc4122()) {
                $this->addFlash('danger', 'Katalogeintrag nicht gefunden.');
                return $this->redirectToDetail($invoice);
            }

            $invoiceItem = $this->catalogItemMapperService->createInvoiceItemFromCatalogItem($invoice, $item, max($quantity, 0.01));
            if ($customPrice !== '') {
                $invoiceItem->setUnitPriceNet(number_format((float) $customPrice, 2, '.', ''));
                $invoiceItem->calculateTotals();
            }
            $invoiceItem->setSortOrder($invoice->getItems()->count() + 1);
            $invoice->addItem($invoiceItem);
            $invoice->recalculateTotals();

            $this->em->persist($invoiceItem);
            $this->em->flush();

            $this->addFlash('success', 'Katalogposition wurde zur Rechnung hinzugefuegt.');
            return $this->redirectToDetail($invoice);
        }

        return $this->render('admin/tenant/catalog/add_item_to_invoice.html.twig', [
            'invoice' => $invoice,
            'catalogItems' => $catalogItems,
            'backUrl' => $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::DETAIL)
                ->setEntityId($invoice->getId())
                ->generateUrl(),
        ]);
    }

    private function redirectToDetail(Invoice $invoice): Response
    {
        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($invoice->getId())
            ->generateUrl());
    }
}

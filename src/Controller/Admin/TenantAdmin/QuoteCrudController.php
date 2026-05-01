<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Catalog\CatalogItem;
use App\Entity\CRM\Quote;
use App\Enum\QuoteStatus;
use App\Service\Catalog\CatalogItemMapperService;
use App\Service\CRM\OrderCreationService;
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
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class QuoteCrudController extends AbstractTenantCrudController
{
    public function __construct(
        private readonly OrderCreationService $orderCreationService,
        private readonly CatalogItemMapperService $catalogItemMapperService,
        private readonly TenantContext $tenantCtx,
        private readonly TenantModuleChecker $moduleChecker,
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly LanguageOptionsService $languageOptions,
    ) {}

    public static function getEntityFqcn(): string
    {
        return Quote::class;
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof Quote) {
            $locale = trim((string) $entityInstance->getQuoteLocale());
            if ($locale === '' || $locale === 'de_DE') {
                $locale = $entityInstance->getCustomer()?->getPreferredLocale()
                    ?? $entityInstance->getTenant()?->getDefaultLocale()
                    ?? 'de';
            }
            $entityInstance->setQuoteLocale(substr($locale, 0, 10));
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setEntityLabelInSingular('Angebot')
            ->setEntityLabelInPlural('Angebote');
    }

    public function configureActions(Actions $actions): Actions
    {
        $createOrder = Action::new('createOrder', 'Auftrag erstellen', 'fa fa-clipboard-check')
            ->linkToCrudAction('createOrderFromQuote')
            ->displayIf(fn(Quote $q) => $q->getStatus() !== QuoteStatus::Rejected)
            ->addCssClass('btn btn-success btn-sm');

        $markSent = Action::new('markSent', 'Als versendet markieren', 'fa fa-paper-plane')
            ->linkToCrudAction('markAsSent')
            ->displayIf(fn(Quote $q) => $q->getStatus() === QuoteStatus::Draft)
            ->addCssClass('btn btn-primary btn-sm');

        $addCatalogItem = Action::new('addCatalogItem', 'Produkt/Dienstleistung hinzufuegen', 'fa fa-plus')
            ->linkToCrudAction('addCatalogItem')
            ->addCssClass('btn btn-info btn-sm');

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, $createOrder)
            ->add(Crud::PAGE_DETAIL, $markSent)
            ->add(Crud::PAGE_DETAIL, $addCatalogItem)
            ->add(Crud::PAGE_INDEX, $createOrder);
    }

    public function configureFields(string $pageName): iterable
    {
        // Index
        yield TextField::new('quoteNumber', 'Angebotsnr.')->onlyOnIndex();
        yield ChoiceField::new('status', 'Status')
            ->renderAsBadges([
                QuoteStatus::Draft->value    => 'secondary',
                QuoteStatus::Sent->value     => 'primary',
                QuoteStatus::Accepted->value => 'success',
                QuoteStatus::Rejected->value => 'danger',
                QuoteStatus::Expired->value  => 'warning',
            ])
            ->formatValue(fn(?QuoteStatus $v) => $v?->label())
            ->onlyOnIndex();
        yield AssociationField::new('customer', 'Kunde')->onlyOnIndex();
        yield AssociationField::new('vehicle', 'Fahrzeug')->onlyOnIndex();
        yield MoneyField::new('totalGross', 'Brutto')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->onlyOnIndex();
        yield DateField::new('validUntil', 'Gültig bis')->onlyOnIndex();
        yield DateTimeField::new('sentAt', 'Gesendet')->onlyOnIndex();
        yield DateTimeField::new('createdAt', 'Erstellt')->onlyOnIndex();

        // Form panels
        yield FormField::addFieldset('Allgemein')->onlyOnForms();
        yield TextField::new('quoteNumber', 'Angebotsnr.')->onlyOnForms();
        yield TextField::new('currency', 'Währung')->onlyOnForms();
        $localeChoices = $this->languageOptions->getLocaleChoices();
        yield ChoiceField::new('quoteLocale', 'Dokumentensprache')
            ->setChoices($localeChoices)
            ->onlyOnForms();
        yield DateField::new('validUntil', 'Gültig bis')->onlyOnForms();

        yield FormField::addFieldset('Kunde / Fahrzeug')->onlyOnForms();
        yield AssociationField::new('customer', 'Kunde')->onlyOnForms();
        yield AssociationField::new('vehicle', 'Fahrzeug')->onlyOnForms();
        yield AssociationField::new('lead', 'Lead')->onlyOnForms();
        yield AssociationField::new('assignedUser', 'Bearbeiter')->onlyOnForms();
        yield AssociationField::new('createdBy', 'Erstellt von')->onlyOnForms()->setRequired(false);

        yield FormField::addFieldset('Beträge')->onlyOnForms();
        yield MoneyField::new('discountAmount', 'Rabatt (fix)')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->onlyOnForms();
        yield TextField::new('discountPercent', 'Rabatt (%)')->onlyOnForms()->setRequired(false);
        yield MoneyField::new('totalNet', 'Netto')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->onlyOnForms()
            ->setFormTypeOption('disabled', true);
        yield MoneyField::new('totalGross', 'Brutto')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->onlyOnForms()
            ->setFormTypeOption('disabled', true);

        yield FormField::addFieldset('Texte')->onlyOnForms();
        yield TextareaField::new('introText', 'Einleitungstext')->onlyOnForms();
        yield TextareaField::new('termsText', 'AGB / Konditionen')->onlyOnForms();
        yield TextareaField::new('footerText', 'Fußtext')->onlyOnForms();
        yield TextareaField::new('customerNotes', 'Kundennotizen')->onlyOnForms();
        yield TextareaField::new('internalNotes', 'Interne Notizen')->onlyOnForms();

        yield FormField::addFieldset('Status')->onlyOnForms();
        yield ChoiceField::new('status', 'Status')
            ->setChoices(QuoteStatus::cases())
            ->setFormTypeOption('choice_label', fn(QuoteStatus $s) => $s->label())
            ->onlyOnForms();
        yield DateTimeField::new('sentAt', 'Gesendet am')->onlyOnForms();
        yield DateTimeField::new('acceptedAt', 'Akzeptiert am')->onlyOnForms();
        yield DateTimeField::new('rejectedAt', 'Abgelehnt am')->onlyOnForms();
        yield DateTimeField::new('publicViewedAt', 'Öffentlich angesehen am')->onlyOnForms();

        yield FormField::addFieldset('Public Link')->onlyOnForms();
        yield TextField::new('publicToken', 'Public Token')->onlyOnForms()->setRequired(false);
    }

    #[AdminRoute(path: '/create-order', name: 'create_order')]
    public function createOrderFromQuote(AdminContext $context): Response
    {
        /** @var Quote $quote */
        $quote = $context->getEntity()->getInstance();
        $user = $this->getUser();

        try {
            $order = $this->orderCreationService->createOrderFromQuote($quote, $user);
            $this->addFlash('success', 'Auftrag ' . $order->getOrderNumber() . ' erfolgreich erstellt.');

            $url = $this->adminUrlGenerator
                ->setController(OrderCrudController::class)
                ->setAction(Action::DETAIL)
                ->setEntityId($order->getId())
                ->generateUrl();

            return new RedirectResponse($url);
        } catch (\Exception $e) {
            $this->addFlash('danger', 'Fehler beim Erstellen des Auftrags: ' . $e->getMessage());
            return $this->redirect($this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::DETAIL)
                ->setEntityId($quote->getId())
                ->generateUrl());
        }
    }

    #[AdminRoute(path: '/mark-sent', name: 'mark_sent')]
    public function markAsSent(AdminContext $context): Response
    {
        /** @var Quote $quote */
        $quote = $context->getEntity()->getInstance();
        $quote->setStatus(QuoteStatus::Sent);
        $quote->setSentAt(new \DateTimeImmutable());
        $this->em->flush();

        $this->addFlash('success', 'Angebot als versendet markiert.');

        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($quote->getId())
            ->generateUrl());
    }

    #[AdminRoute(path: '/add-catalog-item', name: 'add_catalog_item')]
    public function addCatalogItem(AdminContext $context): Response
    {
        /** @var Quote $quote */
        $quote = $context->getEntity()->getInstance();
        $tenant = $this->tenantCtx->requireTenant();

        if (!$this->moduleChecker->hasModule($tenant, 'catalog')) {
            $this->addFlash('warning', 'Das Katalog-Modul ist fuer diesen Mandanten nicht aktiv.');
            return $this->redirectToDetail($quote);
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
                return $this->redirectToDetail($quote);
            }

            $quoteItem = $this->catalogItemMapperService->createQuoteItemFromCatalogItem($quote, $item, max($quantity, 0.01));
            if ($customPrice !== '') {
                $quoteItem->setUnitPrice(number_format((float) $customPrice, 2, '.', ''));
                $quoteItem->calculateTotals();
            }
            $quoteItem->setPosition($quote->getItems()->count() + 1);

            $quote->addItem($quoteItem);
            $quote->recalculateTotals();
            $this->em->persist($quoteItem);
            $this->em->flush();

            $this->addFlash('success', 'Katalogposition wurde zum Angebot hinzugefuegt.');
            return $this->redirectToDetail($quote);
        }

        return $this->render('admin/tenant/catalog/add_item_to_quote.html.twig', [
            'quote' => $quote,
            'catalogItems' => $catalogItems,
            'backUrl' => $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::DETAIL)
                ->setEntityId($quote->getId())
                ->generateUrl(),
        ]);
    }

    private function redirectToDetail(Quote $quote): Response
    {
        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($quote->getId())
            ->generateUrl());
    }
}

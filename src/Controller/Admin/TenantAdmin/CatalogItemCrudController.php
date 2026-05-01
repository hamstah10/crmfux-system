<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Catalog\CatalogCategory;
use App\Entity\Catalog\CatalogItem;
use App\Entity\Catalog\CatalogMedia;
use App\Entity\Catalog\CatalogTag;
use App\Service\Catalog\CatalogMediaStorageService;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\NumericFilter;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

class CatalogItemCrudController extends AbstractCatalogCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly CatalogMediaStorageService $catalogMediaStorageService,
    ) {}

    public static function getEntityFqcn(): string
    {
        return CatalogItem::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Produkt / Dienstleistung')
            ->setEntityLabelInPlural('Produkte & Dienstleistungen')
            ->setDefaultSort(['sortOrder' => 'ASC', 'createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $duplicate = Action::new('duplicateItem', 'Duplizieren', 'fa fa-copy')
            ->linkToCrudAction('duplicateItem')
            ->addCssClass('btn btn-secondary btn-sm');

        $archive = Action::new('archiveItem', 'Archivieren', 'fa fa-archive')
            ->linkToCrudAction('archiveItem')
            ->displayIf(fn (CatalogItem $item) => $item->getStatus() !== CatalogItem::STATUS_ARCHIVED)
            ->addCssClass('btn btn-warning btn-sm');

        $media = Action::new('manageMedia', 'Medien', 'fa fa-photo-video')
            ->linkToCrudAction('manageMedia')
            ->addCssClass('btn btn-info btn-sm');

        $uploadMedia = Action::new('uploadMedia', 'Medium hochladen', 'fa fa-upload')
            ->linkToCrudAction('uploadMedia')
            ->addCssClass('btn btn-outline-info btn-sm');

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $duplicate)
            ->add(Crud::PAGE_INDEX, $archive)
            ->add(Crud::PAGE_INDEX, $media)
            ->add(Crud::PAGE_DETAIL, $duplicate)
            ->add(Crud::PAGE_DETAIL, $archive)
            ->add(Crud::PAGE_DETAIL, $media)
            ->add(Crud::PAGE_DETAIL, $uploadMedia);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('type', 'Typ')->setChoices([
                'Produkt' => CatalogItem::TYPE_PRODUCT,
                'Dienstleistung' => CatalogItem::TYPE_SERVICE,
                'Paket' => CatalogItem::TYPE_PACKAGE,
                'Add-on' => CatalogItem::TYPE_ADDON,
                'Gutschein' => CatalogItem::TYPE_VOUCHER,
                'Gebuehr' => CatalogItem::TYPE_FEE,
            ]))
            ->add(ChoiceFilter::new('status', 'Status')->setChoices([
                'Entwurf' => CatalogItem::STATUS_DRAFT,
                'Aktiv' => CatalogItem::STATUS_ACTIVE,
                'Inaktiv' => CatalogItem::STATUS_INACTIVE,
                'Archiviert' => CatalogItem::STATUS_ARCHIVED,
            ]))
            ->add(ChoiceFilter::new('visibility', 'Sichtbarkeit')->setChoices([
                'Intern' => CatalogItem::VISIBILITY_INTERNAL,
                'Public' => CatalogItem::VISIBILITY_PUBLIC,
                'Widget' => CatalogItem::VISIBILITY_WIDGET,
                'Versteckt' => CatalogItem::VISIBILITY_HIDDEN,
            ]))
            ->add(EntityFilter::new('category', 'Kategorie')->setFormTypeOption('class', CatalogCategory::class))
            ->add(EntityFilter::new('tags', 'Tags')->setFormTypeOption('class', CatalogTag::class))
            ->add(NumericFilter::new('taxRate', 'MwSt.'))
            ->add(BooleanFilter::new('isFeatured', 'Featured'))
            ->add(BooleanFilter::new('isBookable', 'Bookable'));
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('itemNumber', 'Artikelnummer')->onlyOnIndex();
        yield TextField::new('sku', 'SKU')->onlyOnIndex();
        yield TextField::new('name', 'Name');
        yield ChoiceField::new('type', 'Typ')->setChoices([
            'Produkt' => CatalogItem::TYPE_PRODUCT,
            'Dienstleistung' => CatalogItem::TYPE_SERVICE,
            'Paket' => CatalogItem::TYPE_PACKAGE,
            'Add-on' => CatalogItem::TYPE_ADDON,
            'Gutschein' => CatalogItem::TYPE_VOUCHER,
            'Gebuehr' => CatalogItem::TYPE_FEE,
        ]);
        yield AssociationField::new('category', 'Kategorie')->setRequired(false);
        yield ChoiceField::new('status', 'Status')->setChoices([
            'Entwurf' => CatalogItem::STATUS_DRAFT,
            'Aktiv' => CatalogItem::STATUS_ACTIVE,
            'Inaktiv' => CatalogItem::STATUS_INACTIVE,
            'Archiviert' => CatalogItem::STATUS_ARCHIVED,
        ]);
        yield ChoiceField::new('visibility', 'Sichtbarkeit')->setChoices([
            'Intern' => CatalogItem::VISIBILITY_INTERNAL,
            'Public' => CatalogItem::VISIBILITY_PUBLIC,
            'Widget' => CatalogItem::VISIBILITY_WIDGET,
            'Versteckt' => CatalogItem::VISIBILITY_HIDDEN,
        ]);
        yield MoneyField::new('purchasePriceNet', 'EK netto')->setCurrency('EUR')->setStoredAsCents(false);
        yield MoneyField::new('regularPriceNet', 'VK netto')->setCurrency('EUR')->setStoredAsCents(false);
        yield MoneyField::new('salePriceNet', 'Sale netto')->setCurrency('EUR')->setStoredAsCents(false);
        yield NumberField::new('taxRate', 'MwSt. %');
        yield BooleanField::new('isFeatured', 'Featured');
        yield BooleanField::new('isBookable', 'Bookable');

        yield FormField::addFieldset('Allgemein')->onlyOnForms();
        yield TextField::new('itemNumber', 'Artikelnummer')->onlyOnForms()->setRequired(false);
        yield TextField::new('sku', 'SKU')->onlyOnForms()->setRequired(false);
        yield TextField::new('slug', 'Slug')->onlyOnForms()->setRequired(false);
        yield TextField::new('serviceKey', 'Service Key')->onlyOnForms()->setRequired(false);
        yield TextField::new('stageKey', 'Stage Key')->onlyOnForms()->setRequired(false);
        yield TextField::new('unit', 'Einheit')->onlyOnForms();
        yield IntegerField::new('durationMinutes', 'Dauer (Min)')->onlyOnForms()->setRequired(false);

        yield FormField::addFieldset('Beschreibung')->onlyOnForms();
        yield TextareaField::new('shortDescription', 'Kurzbeschreibung')->onlyOnForms()->setRequired(false);
        yield TextareaField::new('description', 'Beschreibung')->onlyOnForms()->setRequired(false);
        yield AssociationField::new('tags', 'Tags')->onlyOnForms()->setFormTypeOption('by_reference', false)->setRequired(false);

        yield FormField::addFieldset('Preise')->onlyOnForms();
        yield MoneyField::new('purchasePriceNet', 'EK netto')->setCurrency('EUR')->setStoredAsCents(false)->onlyOnForms()->setRequired(false);
        yield MoneyField::new('regularPriceNet', 'VK netto')->setCurrency('EUR')->setStoredAsCents(false)->onlyOnForms();
        yield MoneyField::new('salePriceNet', 'Sale netto')->setCurrency('EUR')->setStoredAsCents(false)->onlyOnForms()->setRequired(false);
        yield NumberField::new('taxRate', 'MwSt. %')->onlyOnForms();
        yield TextField::new('currency', 'Waehrung')->onlyOnForms();

        yield FormField::addFieldset('Lager / Buchung')->onlyOnForms();
        yield BooleanField::new('requiresVehicle', 'Fahrzeug erforderlich')->onlyOnForms();
        yield BooleanField::new('requiresAppointment', 'Termin erforderlich')->onlyOnForms();
        yield BooleanField::new('stockTrackingEnabled', 'Lagertracking')->onlyOnForms();
        yield IntegerField::new('stockQuantity', 'Lagerbestand')->onlyOnForms()->setRequired(false);
        yield IntegerField::new('lowStockThreshold', 'Mindestbestand')->onlyOnForms()->setRequired(false);
        yield BooleanField::new('isRecurring', 'Wiederkehrend')->onlyOnForms();
        yield BooleanField::new('isDigital', 'Digital')->onlyOnForms();

        yield FormField::addFieldset('Weitere Daten')->onlyOnForms();
        yield TextField::new('manufacturer', 'Hersteller')->onlyOnForms()->setRequired(false);
        yield TextField::new('brand', 'Marke')->onlyOnForms()->setRequired(false);
        yield TextField::new('supplier', 'Lieferant')->onlyOnForms()->setRequired(false);
        yield TextField::new('supplierSku', 'Lieferanten-SKU')->onlyOnForms()->setRequired(false);
        yield TextField::new('metaTitle', 'Meta Title')->onlyOnForms()->setRequired(false);
        yield TextareaField::new('metaDescription', 'Meta Description')->onlyOnForms()->setRequired(false);
        yield TextareaField::new('internalNotes', 'Interne Notizen')->onlyOnForms()->setRequired(false);
        yield TextareaField::new('customerNotes', 'Kundennotizen')->onlyOnForms()->setRequired(false);
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof CatalogItem) {
            $this->fillDerivedFields($entityInstance);
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof CatalogItem) {
            $this->fillDerivedFields($entityInstance);
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    #[AdminRoute(path: '/duplicate', name: 'duplicate')]
    public function duplicateItem(AdminContext $context): Response
    {
        /** @var CatalogItem $item */
        $item = $context->getEntity()->getInstance();
        $copy = clone $item;
        $copy->setItemNumber('');
        $copy->setSlug($item->getSlug() !== null ? $item->getSlug() . '-copy' : null);
        $copy->setStatus(CatalogItem::STATUS_DRAFT);
        $copy->setName($item->getName() . ' (Kopie)');
        $copy->setCreatedBy($this->getUser());
        $this->fillDerivedFields($copy);

        $this->em->persist($copy);
        $this->em->flush();
        $this->addFlash('success', 'Katalogeintrag dupliziert.');

        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($copy->getId())
            ->generateUrl());
    }

    #[AdminRoute(path: '/archive', name: 'archive')]
    public function archiveItem(AdminContext $context): Response
    {
        /** @var CatalogItem $item */
        $item = $context->getEntity()->getInstance();
        $item->setStatus(CatalogItem::STATUS_ARCHIVED);
        $item->setVisibility(CatalogItem::VISIBILITY_HIDDEN);
        $this->em->flush();

        $this->addFlash('success', 'Katalogeintrag archiviert.');

        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->generateUrl());
    }

    #[AdminRoute(path: '/media', name: 'media')]
    public function manageMedia(AdminContext $context): Response
    {
        /** @var CatalogItem $item */
        $item = $context->getEntity()->getInstance();

        return $this->redirect($this->adminUrlGenerator
            ->setController(CatalogMediaCrudController::class)
            ->setAction(Action::INDEX)
            ->set('filters[catalogItem][comparison]', '=')
            ->set('filters[catalogItem][value]', (string) $item->getId())
            ->generateUrl());
    }

    #[AdminRoute(path: '/upload-media', name: 'upload_media')]
    public function uploadMedia(AdminContext $context): Response
    {
        /** @var CatalogItem $item */
        $item = $context->getEntity()->getInstance();
        $request = $context->getRequest();

        if ($request->isMethod('POST')) {
            $type = (string) $request->request->get('type', CatalogMedia::TYPE_IMAGE);
            $uploadedFile = $request->files->get('file');

            if ($uploadedFile === null) {
                $this->addFlash('danger', 'Bitte eine Datei auswaehlen.');
                return $this->redirectToDetail($item);
            }

            try {
                $this->catalogMediaStorageService->storeMedia($item, $uploadedFile, $type);
                $this->addFlash('success', 'Medium wurde hochgeladen.');
            } catch (\Throwable $e) {
                $this->addFlash('danger', 'Upload fehlgeschlagen: ' . $e->getMessage());
            }

            return $this->redirectToDetail($item);
        }

        return $this->render('admin/tenant/catalog/upload_media.html.twig', [
            'item' => $item,
            'backUrl' => $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::DETAIL)
                ->setEntityId($item->getId())
                ->generateUrl(),
        ]);
    }

    private function fillDerivedFields(CatalogItem $item): void
    {
        if ($item->getSlug() === null || trim($item->getSlug()) === '') {
            $item->setSlug($this->slugify($item->getName()));
        } else {
            $item->setSlug($this->slugify((string) $item->getSlug()));
        }

        if (trim($item->getItemNumber()) === '') {
            $item->setItemNumber($this->generateItemNumber());
        }
    }

    private function generateItemNumber(): string
    {
        $year = (new \DateTimeImmutable())->format('Y');
        $prefix = 'KA-' . $year . '-';

        $count = (int) $this->em->createQueryBuilder()
            ->select('COUNT(ci.id)')
            ->from(CatalogItem::class, 'ci')
            ->andWhere('ci.itemNumber LIKE :prefix')
            ->setParameter('prefix', $prefix . '%')
            ->getQuery()
            ->getSingleScalarResult();

        return sprintf('%s%04d', $prefix, $count + 1);
    }

    private function slugify(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? 'item';
        return trim($value, '-') ?: 'item';
    }
}

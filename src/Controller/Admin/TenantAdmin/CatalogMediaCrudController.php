<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Catalog\CatalogMedia;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;

class CatalogMediaCrudController extends AbstractCatalogCrudController
{
    public static function getEntityFqcn(): string
    {
        return CatalogMedia::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Medium')
            ->setEntityLabelInPlural('Medien')
            ->setDefaultSort(['sortOrder' => 'ASC', 'createdAt' => 'DESC']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('type', 'Typ')->setChoices([
                'Bild' => CatalogMedia::TYPE_IMAGE,
                'Video' => CatalogMedia::TYPE_VIDEO,
                'PDF' => CatalogMedia::TYPE_PDF,
                'Dokument' => CatalogMedia::TYPE_DOCUMENT,
                'Manual' => CatalogMedia::TYPE_MANUAL,
                'Zertifikat' => CatalogMedia::TYPE_CERTIFICATE,
                'Sonstiges' => CatalogMedia::TYPE_OTHER,
            ]))
            ->add(EntityFilter::new('catalogItem', 'Katalogeintrag'));
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('catalogItem', 'Katalogeintrag')->setRequired(false);
        yield ChoiceField::new('type', 'Typ')->setChoices([
            'Bild' => CatalogMedia::TYPE_IMAGE,
            'Video' => CatalogMedia::TYPE_VIDEO,
            'PDF' => CatalogMedia::TYPE_PDF,
            'Dokument' => CatalogMedia::TYPE_DOCUMENT,
            'Manual' => CatalogMedia::TYPE_MANUAL,
            'Zertifikat' => CatalogMedia::TYPE_CERTIFICATE,
            'Sonstiges' => CatalogMedia::TYPE_OTHER,
        ]);
        yield TextField::new('title', 'Titel')->setRequired(false);
        yield TextareaField::new('description', 'Beschreibung')->setRequired(false)->hideOnIndex();
        yield TextField::new('originalFilename', 'Originaldatei')->hideOnForm();
        yield TextField::new('storedFilename', 'Gespeicherte Datei')->hideOnForm();
        yield TextField::new('storagePath', 'Pfad');
        yield TextField::new('publicUrl', 'Public URL')->setRequired(false);
        yield TextField::new('mimeType', 'MIME')->setRequired(false)->hideOnIndex();
        yield IntegerField::new('fileSize', 'Dateigroesse')->setRequired(false)->hideOnIndex();
        yield IntegerField::new('sortOrder', 'Sortierung');
        yield BooleanField::new('isPrimary', 'Primaer');
    }
}

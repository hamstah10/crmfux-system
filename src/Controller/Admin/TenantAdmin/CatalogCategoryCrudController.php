<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Catalog\CatalogCategory;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class CatalogCategoryCrudController extends AbstractCatalogCrudController
{
    public static function getEntityFqcn(): string
    {
        return CatalogCategory::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Kategorie')
            ->setEntityLabelInPlural('Kategorien')
            ->setDefaultSort(['sortOrder' => 'ASC', 'name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Name');
        yield TextField::new('slug', 'Slug');
        yield AssociationField::new('parent', 'Elternkategorie')->setRequired(false)->hideOnIndex();
        yield TextareaField::new('description', 'Beschreibung')->setRequired(false)->hideOnIndex();
        yield TextField::new('image', 'Bild')->setRequired(false)->hideOnIndex();
        yield TextField::new('icon', 'Icon')->setRequired(false)->hideOnIndex();
        yield BooleanField::new('isActive', 'Aktiv');
        yield IntegerField::new('sortOrder', 'Sortierung')->hideOnIndex();
    }
}

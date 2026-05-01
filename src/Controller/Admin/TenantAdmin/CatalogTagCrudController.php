<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Catalog\CatalogTag;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ColorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class CatalogTagCrudController extends AbstractCatalogCrudController
{
    public static function getEntityFqcn(): string
    {
        return CatalogTag::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Tag')
            ->setEntityLabelInPlural('Tags')
            ->setDefaultSort(['name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Name');
        yield TextField::new('slug', 'Slug');
        yield ColorField::new('color', 'Farbe')->setRequired(false);
        yield BooleanField::new('isActive', 'Aktiv');
    }
}

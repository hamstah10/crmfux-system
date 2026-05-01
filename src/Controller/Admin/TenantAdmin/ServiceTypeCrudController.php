<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\VehicleData\ServiceType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class ServiceTypeCrudController extends AbstractTenantCrudController
{
    public static function getEntityFqcn(): string
    {
        return ServiceType::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setDefaultSort(['sortOrder' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('key', 'Key');
        yield TextField::new('name', 'Name');
        yield TextareaField::new('description', 'Beschreibung')->setRequired(false);
        yield BooleanField::new('isActive', 'Aktiv');
        yield IntegerField::new('sortOrder', 'Sortierung');
    }
}

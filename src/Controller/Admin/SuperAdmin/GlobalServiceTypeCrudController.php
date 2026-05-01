<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\VehicleData\ServiceType;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class GlobalServiceTypeCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ServiceType::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('tenant', 'Tenant')->setRequired(false);
        yield TextField::new('key', 'Key');
        yield TextField::new('name', 'Name');
        yield TextareaField::new('description', 'Beschreibung')->setRequired(false);
        yield BooleanField::new('isActive', 'Aktiv');
        yield IntegerField::new('sortOrder', 'Sortierung');
    }
}

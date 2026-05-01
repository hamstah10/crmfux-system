<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\Core\TenantModule;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;

#[IsGranted('ROLE_SUPER_ADMIN')]
class TenantModuleCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return TenantModule::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnIndex();
        yield AssociationField::new('tenant', 'Mandant');
        yield AssociationField::new('module', 'Modul');
        yield BooleanField::new('isEnabled', 'Aktiv');
        yield DateTimeField::new('enabledAt', 'Aktiviert am')->onlyOnIndex();
    }
}

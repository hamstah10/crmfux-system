<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\VehicleData\ApiVehicleReference;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class ApiVehicleReferenceCrudController extends AbstractTenantCrudController
{
    public static function getEntityFqcn(): string
    {
        return ApiVehicleReference::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setEntityLabelInSingular('API-Referenz')
            ->setEntityLabelInPlural('API-Referenzen')
            ->showEntityActionsInlined()
            ->setEntityPermission('ROLE_TENANT_USER');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('createdAt', 'Datum')->onlyOnIndex();
        yield TextField::new('source', 'Quelle')->onlyOnIndex();
        yield TextField::new('externalBrandId', 'Marke ID')->onlyOnIndex();
        yield TextField::new('externalModelId', 'Modell ID')->onlyOnIndex();
        yield TextField::new('externalEngineId', 'Motor ID')->onlyOnIndex();
        yield AssociationField::new('lead', 'Lead')->setRequired(false)->onlyOnIndex();
        yield AssociationField::new('vehicle', 'Fahrzeug')->setRequired(false)->onlyOnIndex();
        yield AssociationField::new('quote', 'Angebot')->setRequired(false)->onlyOnIndex();
        yield TextField::new('contextKey', 'Kontext')->onlyOnIndex();
        yield TextField::new('poolKey', 'Pool')->onlyOnIndex();

        // Detail
        yield TextField::new('source', 'Quelle')->onlyOnDetail();
        yield TextField::new('externalTypeId', 'Typ ID')->onlyOnDetail();
        yield TextField::new('externalBrandId', 'Marke ID')->onlyOnDetail();
        yield TextField::new('externalSeriesId', 'Baureihe ID')->onlyOnDetail();
        yield TextField::new('externalModelId', 'Modell ID')->onlyOnDetail();
        yield TextField::new('externalEngineId', 'Motor ID')->onlyOnDetail();
        yield AssociationField::new('lead', 'Lead')->setRequired(false)->onlyOnDetail();
        yield AssociationField::new('vehicle', 'Fahrzeug')->setRequired(false)->onlyOnDetail();
        yield AssociationField::new('quote', 'Angebot')->setRequired(false)->onlyOnDetail();
        yield TextField::new('contextKey', 'Kontext-Key')->onlyOnDetail();
        yield TextField::new('poolKey', 'Pool-Key')->onlyOnDetail();
        yield DateTimeField::new('createdAt', 'Erstellt am')->onlyOnDetail();
    }
}

<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\VehicleData\StageSelection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class StageSelectionCrudController extends AbstractTenantCrudController
{
    public static function getEntityFqcn(): string
    {
        return StageSelection::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('stageName', 'Stage');
        yield AssociationField::new('lead', 'Lead')->setRequired(false);
        yield AssociationField::new('vehicle', 'Fahrzeug')->setRequired(false);
        yield AssociationField::new('quote', 'Angebot')->setRequired(false);
        yield IntegerField::new('stockHp', 'Serie PS')->setRequired(false);
        yield IntegerField::new('tunedHp', 'Tuning PS')->setRequired(false);
        yield MoneyField::new('priceNet', 'Preis Netto')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->setRequired(false);
        yield MoneyField::new('priceGross', 'Preis Brutto')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->setRequired(false);
    }
}

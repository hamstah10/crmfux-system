<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\CRM\Vehicle;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class VehicleCrudController extends AbstractTenantCrudController
{
    public static function getEntityFqcn(): string
    {
        return Vehicle::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setEntityLabelInSingular('Fahrzeug')
            ->setEntityLabelInPlural('Fahrzeuge');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        // Index
        yield TextField::new('licensePlate', 'Kennzeichen')->onlyOnIndex();
        yield TextField::new('vehicleSummary', 'Fahrzeug')->onlyOnIndex();
        yield AssociationField::new('customer', 'Kunde')->onlyOnIndex();
        yield TextField::new('engine', 'Motor')->onlyOnIndex();
        yield TextField::new('stage', 'Stage')->onlyOnIndex();
        yield TextField::new('performanceSummary', 'Leistung')->onlyOnIndex();
        yield IntegerField::new('year', 'Baujahr')->onlyOnIndex();
        yield IntegerField::new('mileage', 'Kilometer')->onlyOnIndex();

        // Form panels
        yield FormField::addFieldset('Fahrzeug')->onlyOnForms();
        yield AssociationField::new('customer', 'Kunde')->onlyOnForms();
        yield TextField::new('brand', 'Marke')->onlyOnForms();
        yield TextField::new('model', 'Modell')->onlyOnForms();
        yield TextField::new('generation', 'Generation')->onlyOnForms();
        yield TextField::new('series', 'Serie/Baureihe')->onlyOnForms();
        yield TextField::new('engine', 'Motor-Bezeichnung')->onlyOnForms();
        yield IntegerField::new('year', 'Baujahr')->onlyOnForms();
        yield DateField::new('constructionDate', 'Baudatum')->onlyOnForms();
        yield DateField::new('firstRegistration', 'Erstzulassung')->onlyOnForms();
        yield TextField::new('vin', 'FIN/VIN')->onlyOnForms();
        yield TextField::new('licensePlate', 'Kennzeichen')->onlyOnForms();
        yield IntegerField::new('mileage', 'Kilometerstand')->onlyOnForms();

        yield FormField::addFieldset('Motor')->onlyOnForms();
        yield TextField::new('engineCode', 'Motorcode')->onlyOnForms();
        yield IntegerField::new('engineDisplacement', 'Hubraum (ccm)')->onlyOnForms();
        yield ChoiceField::new('fuelType', 'Kraftstoff')->setChoices([
            'Benzin' => 'petrol',
            'Diesel' => 'diesel',
            'Hybrid' => 'hybrid',
            'Mild Hybrid' => 'mild_hybrid',
            'Plug-in Hybrid' => 'plug_in_hybrid',
            'Elektro' => 'electric',
            'LPG' => 'lpg',
            'CNG' => 'cng',
            'Sonstiges' => 'other',
        ])->setRequired(false)->onlyOnForms();
        yield ChoiceField::new('gearboxType', 'Getriebe')->setChoices([
            'Manuell' => 'manual',
            'Automatik' => 'automatic',
            'DSG' => 'dsg',
            'CVT' => 'cvt',
            'ZF' => 'zf',
            'Sonstiges' => 'other',
        ])->setRequired(false)->onlyOnForms();
        yield ChoiceField::new('driveType', 'Antrieb')->setChoices([
            'Front' => 'front',
            'Heck' => 'rear',
            'AWD' => 'awd',
            '4Matic' => 'fourmatic',
            'Quattro' => 'quattro',
            'xDrive' => 'xdrive',
            'Sonstiges' => 'other',
        ])->setRequired(false)->onlyOnForms();
        yield TextField::new('transmissionCode', 'Getriebecode')->onlyOnForms();
        yield TextField::new('emissionStandard', 'Abgasnorm')->onlyOnForms();
        yield TextField::new('emissionClass', 'Emissionsklasse')->onlyOnForms();

        yield FormField::addFieldset('Leistung')->onlyOnForms();
        yield IntegerField::new('stockHp', 'PS (Serie)')->onlyOnForms();
        yield IntegerField::new('stockNm', 'Nm (Serie)')->onlyOnForms();
        yield IntegerField::new('tunedHp', 'PS (Tuning)')->onlyOnForms();
        yield IntegerField::new('tunedNm', 'Nm (Tuning)')->onlyOnForms();
        yield ChoiceField::new('stage', 'Stage')
            ->setChoices([
                'Stage 1' => 'stage_1',
                'Stage 2' => 'stage_2',
                'Stage 3' => 'stage_3',
                'Eco' => 'eco',
                'VMax' => 'vmax',
                'DSG' => 'dsg',
                'Custom' => 'custom',
            ])
            ->setRequired(false)
            ->onlyOnForms();
        yield TextField::new('serviceType', 'Service-Typ')->onlyOnForms();

        yield FormField::addFieldset('ECU / Getriebe')->onlyOnForms();
        yield TextField::new('ecuManufacturer', 'ECU-Hersteller')->onlyOnForms();
        yield TextField::new('ecuType', 'ECU-Typ')->onlyOnForms();
        yield TextField::new('ecuSoftwareVersion', 'ECU-Software')->onlyOnForms();
        yield TextField::new('transmissionCode', 'Getriebecode')->onlyOnForms();

        yield FormField::addFieldset('API-Daten')->onlyOnForms();
        yield TextField::new('apiSource', 'API Quelle')->onlyOnForms()->setRequired(false);
        yield TextField::new('apiVehicleId', 'API Fahrzeug-ID')->onlyOnForms()->setRequired(false);

        yield FormField::addFieldset('Notizen')->onlyOnForms();
        yield TextareaField::new('notes', 'Notizen')->onlyOnForms();
    }
}

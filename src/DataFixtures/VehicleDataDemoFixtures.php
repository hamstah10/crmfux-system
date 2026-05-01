<?php

namespace App\DataFixtures;

use App\Entity\Core\Tenant;
use App\Entity\CRM\Lead;
use App\Entity\CRM\Quote;
use App\Entity\CRM\Vehicle;
use App\Entity\VehicleData\ApiVehicleReference;
use App\Entity\VehicleData\ServiceType;
use App\Entity\VehicleData\StageSelection;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class VehicleDataDemoFixtures extends Fixture implements FixtureGroupInterface
{
    public static function getGroups(): array
    {
        return ['demo_vehicle_data'];
    }

    public function load(ObjectManager $manager): void
    {
        /** @var Tenant|null $tenant */
        $tenant = $manager->getRepository(Tenant::class)->findOneBy(['slug' => 'demo']);
        if (!$tenant instanceof Tenant) {
            return;
        }

        $this->seedServiceTypes($manager, $tenant);
        $this->seedStageSelections($manager, $tenant);
        $this->seedApiReferences($manager, $tenant);

        $manager->flush();
    }

    private function seedServiceTypes(ObjectManager $manager, Tenant $tenant): void
    {
        $rows = [
            ['chiptuning', 'Chiptuning', 'Klassische Leistungsoptimierung per Software.'],
            ['dsg_optimierung', 'DSG Optimierung', 'Getriebeoptimierung fuer schnellere Schaltvorgaenge.'],
            ['eco_tuning', 'Eco-Tuning', 'Verbrauchsoptimierung mit Fokus Effizienz.'],
            ['vmax_aufhebung', 'Vmax-Aufhebung', 'Anpassung bzw. Aufhebung der Vmax-Begrenzung.'],
            ['diagnose', 'Diagnose & Softwarecheck', 'Fehlerspeicher, Logs und Softwarestand pruefen.'],
        ];

        foreach ($rows as $index => [$key, $name, $description]) {
            $existing = $manager->getRepository(ServiceType::class)->findOneBy([
                'tenant' => $tenant,
                'key' => $key,
            ]);

            if ($existing instanceof ServiceType) {
                continue;
            }

            $serviceType = new ServiceType();
            $serviceType->setTenant($tenant);
            $serviceType->setKey($key);
            $serviceType->setName($name);
            $serviceType->setDescription($description);
            $serviceType->setIsActive(true);
            $serviceType->setSortOrder($index + 1);
            $manager->persist($serviceType);
        }
    }

    private function seedStageSelections(ObjectManager $manager, Tenant $tenant): void
    {
        $vehicles = $manager->getRepository(Vehicle::class)->findBy(['tenant' => $tenant], ['createdAt' => 'ASC']);
        $leads = $manager->getRepository(Lead::class)->findBy(['tenant' => $tenant], ['createdAt' => 'ASC']);
        $quotes = $manager->getRepository(Quote::class)->findBy(['tenant' => $tenant], ['createdAt' => 'ASC']);

        $rows = [
            ['stage_1', 'Stage 1 Optimierung', 286, 620, 340, 720, '499.00', '593.81'],
            ['stage_2', 'Stage 2 Optimierung', 340, 720, 390, 790, '799.00', '950.81'],
            ['eco', 'Eco-Tuning', 150, 350, 170, 385, '349.00', '415.31'],
            ['dsg', 'DSG Optimierung', 0, 0, 0, 0, '249.00', '296.31'],
        ];

        foreach ($rows as $index => [$stageKey, $stageName, $stockHp, $stockNm, $tunedHp, $tunedNm, $priceNet, $priceGross]) {
            $vehicle = $vehicles[$index % max(count($vehicles), 1)] ?? null;
            $lead = $leads[$index % max(count($leads), 1)] ?? null;
            $quote = $quotes[$index % max(count($quotes), 1)] ?? null;

            $existing = $manager->getRepository(StageSelection::class)->findOneBy([
                'tenant' => $tenant,
                'vehicle' => $vehicle,
                'stageKey' => $stageKey,
            ]);
            if ($existing instanceof StageSelection) {
                continue;
            }

            $selection = new StageSelection();
            $selection->setTenant($tenant);
            $selection->setLead($lead instanceof Lead ? $lead : null);
            $selection->setVehicle($vehicle instanceof Vehicle ? $vehicle : null);
            $selection->setQuote($quote instanceof Quote ? $quote : null);
            $selection->setExternalStageId('ext-stage-' . strtoupper($stageKey));
            $selection->setStageName($stageName);
            $selection->setStageKey($stageKey);
            $selection->setStockHp($stockHp > 0 ? $stockHp : null);
            $selection->setStockNm($stockNm > 0 ? $stockNm : null);
            $selection->setTunedHp($tunedHp > 0 ? $tunedHp : null);
            $selection->setTunedNm($tunedNm > 0 ? $tunedNm : null);
            $selection->setPowerGainHp(($stockHp > 0 && $tunedHp > 0) ? ($tunedHp - $stockHp) : null);
            $selection->setTorqueGainNm(($stockNm > 0 && $tunedNm > 0) ? ($tunedNm - $stockNm) : null);
            $selection->setPriceNet($priceNet);
            $selection->setPriceGross($priceGross);
            $selection->setCurrency('EUR');
            $selection->setRawData([
                'seed' => true,
                'stageKey' => $stageKey,
                'source' => 'demo_vehicle_data_fixtures',
            ]);
            $manager->persist($selection);
        }
    }

    private function seedApiReferences(ObjectManager $manager, Tenant $tenant): void
    {
        $vehicles = $manager->getRepository(Vehicle::class)->findBy(['tenant' => $tenant], ['createdAt' => 'ASC']);
        $leads = $manager->getRepository(Lead::class)->findBy(['tenant' => $tenant], ['createdAt' => 'ASC']);
        $quotes = $manager->getRepository(Quote::class)->findBy(['tenant' => $tenant], ['createdAt' => 'ASC']);

        $rows = [
            ['type_car', 'brand_audi', 'series_a6', 'model_a6_3_0_tdi', 'engine_ddvb_286'],
            ['type_car', 'brand_bmw', 'series_3er', 'model_m3_f80', 'engine_s55_431'],
            ['type_car', 'brand_audi', 'series_a3', 'model_rs3_8v', 'engine_daza_400'],
            ['type_car', 'brand_mercedes', 'series_a_klasse', 'model_a45s_w177', 'engine_m139_421'],
        ];

        foreach ($rows as $index => [$typeId, $brandId, $seriesId, $modelId, $engineId]) {
            $vehicle = $vehicles[$index % max(count($vehicles), 1)] ?? null;
            $lead = $leads[$index % max(count($leads), 1)] ?? null;
            $quote = $quotes[$index % max(count($quotes), 1)] ?? null;

            $existing = $manager->getRepository(ApiVehicleReference::class)->findOneBy([
                'tenant' => $tenant,
                'vehicle' => $vehicle,
                'externalEngineId' => $engineId,
            ]);
            if ($existing instanceof ApiVehicleReference) {
                continue;
            }

            $reference = new ApiVehicleReference();
            $reference->setTenant($tenant);
            $reference->setVehicle($vehicle instanceof Vehicle ? $vehicle : null);
            $reference->setLead($lead instanceof Lead ? $lead : null);
            $reference->setQuote($quote instanceof Quote ? $quote : null);
            $reference->setExternalTypeId($typeId);
            $reference->setExternalBrandId($brandId);
            $reference->setExternalSeriesId($seriesId);
            $reference->setExternalModelId($modelId);
            $reference->setExternalEngineId($engineId);
            $reference->setSource('tuningfux');
            $reference->setContextKey('tuningflow_demo_context');
            $reference->setPoolKey('tuningflow_demo_pool');
            $reference->setRawData([
                'seed' => true,
                'source' => 'demo_vehicle_data_fixtures',
            ]);
            $manager->persist($reference);
        }
    }
}

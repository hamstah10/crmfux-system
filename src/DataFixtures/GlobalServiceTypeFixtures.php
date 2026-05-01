<?php

namespace App\DataFixtures;

use App\Entity\VehicleData\ServiceType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class GlobalServiceTypeFixtures extends Fixture implements FixtureGroupInterface
{
    public static function getGroups(): array
    {
        return ['global', 'service_types'];
    }

    public function load(ObjectManager $manager): void
    {
        // Remove existing global service types to avoid duplicates
        $existing = $manager->getRepository(ServiceType::class)->findBy(['tenant' => null]);
        foreach ($existing as $st) {
            $manager->remove($st);
        }
        $manager->flush();

        $types = [
            // key                  name                                    description                                                     sort
            ['obd_tuning',         'OBD-Tuning',                          'Softwareoptimierung direkt über den OBD-II-Anschluss.',          1],
            ['bench_tuning',       'Bench-Tuning',                        'Steuergerät wird ausgebaut und auf dem Bench programmiert.',      2],
            ['stage_1',            'Stage 1',                             'Reine Softwareoptimierung ohne Hardwareänderungen.',              3],
            ['stage_2',            'Stage 2',                             'Softwareoptimierung mit Hardwareänderungen (z. B. Downpipe).',    4],
            ['stage_3',            'Stage 3',                             'Vollausbau mit motorsportlichen Hardwareänderungen.',             5],
            ['dpf_off',            'DPF OFF',                             'Deaktivierung des Dieselpartikelfilters (nur Offroad/Motorsport).', 6],
            ['gpf_off',            'GPF OFF',                             'Deaktivierung des Ottopartikelfilters (nur Offroad/Motorsport).', 7],
            ['egr_off',            'EGR OFF / AGR OFF',                   'Deaktivierung des Abgasrückführungssystems.',                     8],
            ['adblue_off',         'AdBlue OFF / SCR OFF',                'Deaktivierung der AdBlue-Harnstoffeinspritzung.',                 9],
            ['dtc_off',            'DTC OFF',                             'Ausblenden von Fehlercode-Einträgen im Steuergerät.',             10],
            ['vmax_off',           'Vmax OFF',                            'Entfernung der elektronischen Geschwindigkeitsbegrenzung.',       11],
            ['dsg_tuning',         'DSG- / Getriebeoptimierung',          'Anpassung der Schaltkennfelder für DSG- und Automatikgetriebe.',  12],
            ['pops_bangs',         'Pops & Bangs',                        'Knall- und Fehlzündungsgeräusche beim Gaswegnehmen.',             13],
            ['launch_control',     'Launch Control',                      'Aktivierung oder Optimierung der Launch-Control-Funktion.',       14],
            ['hardcut_limiter',    'Hardcut Limiter',                     'Scharfer Drehzahlbegrenzer mit Zündunterbrechung.',               15],
            ['flex_fuel',          'Flex-Fuel / E85',                     'Ethanol-kompatibler Kennfeldsatz für E85-Betrieb.',               16],
            ['immo_off',           'Immo OFF',                            'Deaktivierung der Wegfahrsperre im Steuergerät.',                 17],
            ['diagnose',           'Diagnose',                            'Fahrzeugdiagnose mit Fehlerauslesen und Analyse.',                18],
            ['dyno',               'Leistungsprüfstand',                  'Leistungsmessung auf dem Rollenprüfstand (kW/PS & Nm).',          19],
            ['motorsport',         'Motorsport-Tuning',                   'Spezifische Abstimmung für Renn- und Motorsportanwendungen.',     20],
        ];

        foreach ($types as [$key, $name, $description, $sortOrder]) {
            $st = new ServiceType();
            $st->setTenant(null)
               ->setKey($key)
               ->setName($name)
               ->setDescription($description)
               ->setSortOrder($sortOrder)
               ->setIsActive(true);
            $manager->persist($st);
        }

        $manager->flush();

        echo sprintf("  ✓ %d globale Service-Typen angelegt.\n", count($types));
    }
}

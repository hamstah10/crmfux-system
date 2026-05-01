<?php

namespace App\DataFixtures;

use App\Entity\Core\Module;
use App\Entity\Core\SubscriptionPlan;
use App\Entity\Core\User;
use App\Entity\PlatformBilling\PlatformBillingSettings;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {}

    public function load(ObjectManager $manager): void
    {
        $superAdmin = new User();
        $superAdmin->setEmail('admin@tuningflow.de');
        $superAdmin->setFirstName('Super');
        $superAdmin->setLastName('Admin');
        $superAdmin->setRoles([User::ROLE_SUPER_ADMIN]);
        $superAdmin->setPassword($this->passwordHasher->hashPassword($superAdmin, 'admin1234'));
        $manager->persist($superAdmin);

        $modules = [
            ['crm_core', 'CRM Core', true],
            ['billing', 'Rechnungsmodul', false],
            ['vehicle_api', 'Fahrzeugdaten-API', false],
            ['website_widget', 'Website-Widget', false],
            ['payments', 'Zahlungen', false],
            ['communication', 'Kommunikation', false],
            ['catalog', 'Produkte & Dienstleistungen', false],
            ['file_upload', 'Datei-Upload', false],
            ['analytics', 'Analytics', false],
            ['partner_portal', 'Partner-Portal', false],
        ];

        foreach ($modules as [$key, $name, $isCore]) {
            $module = new Module();
            $module->setKey($key);
            $module->setName($name);
            $module->setIsCoreModule($isCore);
            $manager->persist($module);
        }

        $plans = [
            [
                'key' => 'starter',
                'name' => 'Starter',
                'monthly' => '49.00',
                'yearly' => '490.00',
                'users' => 2,
                'api' => 1000,
                'support' => 'standard',
                'modules' => ['crm_core'],
                'sort' => 10,
            ],
            [
                'key' => 'professional',
                'name' => 'Professional',
                'monthly' => '149.00',
                'yearly' => '1490.00',
                'users' => 5,
                'api' => 10000,
                'support' => 'priority',
                'modules' => ['crm_core', 'billing', 'vehicle_api', 'website_widget'],
                'sort' => 20,
            ],
            [
                'key' => 'business',
                'name' => 'Business',
                'monthly' => '299.00',
                'yearly' => '2990.00',
                'users' => 15,
                'api' => 50000,
                'support' => 'priority',
                'modules' => ['crm_core', 'billing', 'vehicle_api', 'website_widget', 'communication', 'catalog', 'analytics'],
                'sort' => 30,
            ],
            [
                'key' => 'enterprise',
                'name' => 'Enterprise',
                'monthly' => '799.00',
                'yearly' => '7990.00',
                'users' => 100,
                'api' => 200000,
                'support' => 'enterprise',
                'modules' => ['crm_core', 'billing', 'vehicle_api', 'website_widget', 'communication', 'catalog', 'analytics', 'partner_portal'],
                'sort' => 40,
            ],
        ];

        foreach ($plans as $planData) {
            $plan = new SubscriptionPlan();
            $plan->setKey($planData['key']);
            $plan->setName($planData['name']);
            $plan->setMonthlyPriceNet($planData['monthly']);
            $plan->setYearlyPriceNet($planData['yearly']);
            $plan->setCurrency('EUR');
            $plan->setTaxRate('19.00');
            $plan->setUserLimit($planData['users']);
            $plan->setApiRequestLimit($planData['api']);
            $plan->setSupportLevel($planData['support']);
            $plan->setSortOrder($planData['sort']);
            $plan->setIncludesJson([
                'modules' => $planData['modules'],
                'limits' => [
                    'users' => $planData['users'],
                    'apiRequests' => $planData['api'],
                ],
            ]);
            $manager->persist($plan);
        }

        $platformBillingSettings = new PlatformBillingSettings();
        $platformBillingSettings->setCompanyName('TuningFlow / Intelligent Automotive');
        $platformBillingSettings->setStreet('Musterstraße');
        $platformBillingSettings->setPostalCode('27568');
        $platformBillingSettings->setCity('Bremerhaven');
        $platformBillingSettings->setCountry('DE');
        $platformBillingSettings->setEmail('billing@tuningflow.de');
        $platformBillingSettings->setDefaultCurrency('EUR');
        $platformBillingSettings->setDefaultVatRate('19.00');
        $platformBillingSettings->setInvoicePrefix('TF');
        $platformBillingSettings->setDefaultPaymentDueDays(7);
        $manager->persist($platformBillingSettings);

        $manager->flush();
    }
}

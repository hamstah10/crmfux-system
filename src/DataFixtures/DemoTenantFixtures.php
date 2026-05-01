<?php

namespace App\DataFixtures;

use App\Entity\Core\Module;
use App\Entity\Core\ActivityLog;
use App\Entity\Core\SubscriptionPlan;
use App\Entity\Core\Tenant;
use App\Entity\Core\TenantModule;
use App\Entity\Core\TenantSubscription;
use App\Entity\Core\User;
use App\Entity\CRM\Appointment;
use App\Entity\CRM\CommunicationLog;
use App\Entity\CRM\Customer;
use App\Entity\CRM\FollowUp;
use App\Entity\CRM\Lead;
use App\Entity\CRM\Note;
use App\Entity\Billing\Invoice;
use App\Entity\Billing\InvoiceItem;
use App\Entity\Billing\InvoiceNumberRange;
use App\Entity\Catalog\CatalogCategory;
use App\Entity\Catalog\CatalogItem;
use App\Entity\Catalog\CatalogTag;
use App\Entity\CRM\Order;
use App\Entity\CRM\Quote;
use App\Entity\CRM\QuoteItem;
use App\Entity\CRM\Vehicle;
use App\Entity\VehicleData\ServiceType;
use App\Entity\VehicleData\VehicleApiConnection;
use App\Entity\PlatformBilling\PlatformInvoice as SaaSPlatformInvoice;
use App\Entity\PlatformBilling\PlatformInvoiceItem as SaaSPlatformInvoiceItem;
use App\Entity\PlatformBilling\PlatformPayment as SaaSPlatformPayment;
use App\Enum\AppointmentStatus;
use App\Enum\AppointmentType;
use App\Enum\InvoiceStatus;
use App\Enum\LeadStatus;
use App\Enum\OrderStatus;
use App\Enum\PaymentStatus;
use App\Enum\QuoteStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class DemoTenantFixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {}

    public static function getGroups(): array
    {
        return ['demo'];
    }

    public function load(ObjectManager $manager): void
    {
        // ----------------------------------------------------------------
        // Tenant
        // ----------------------------------------------------------------
        $tenant = $manager->getRepository(Tenant::class)->findOneBy(['slug' => 'demo']);
        if ($tenant instanceof Tenant) {
            $isAlreadySeeded = $manager->getRepository(Customer::class)->count(['tenant' => $tenant]) > 0
                || $manager->getRepository(CatalogItem::class)->count(['tenant' => $tenant]) > 0
                || $manager->getRepository(Lead::class)->count(['tenant' => $tenant]) > 0;

            if ($isAlreadySeeded) {
                return;
            }
        } else {
            $tenant = new Tenant();
            $tenant->setSlug('demo');
            $manager->persist($tenant);
        }

        $tenant->setName('TuningFlow Demo Werkstatt GmbH');
        $tenant->setCompanyName('TuningFlow Demo Werkstatt GmbH');
        $tenant->setLegalName('TuningFlow Demo Werkstatt GmbH');
        $tenant->setTradeName('Chip Performance Nord');
        $tenant->setContactPersonFirstName('Max');
        $tenant->setContactPersonLastName('Mustermann');
        $tenant->setContactPersonPosition('Inhaber');
        $tenant->setEmail('info@example.com');
        $tenant->setPhone('+49 471 123456');
        $tenant->setMobile('+49 171 1234567');
        $tenant->setWebsite('https://example.com');
        $tenant->setStreet('Musterstraße');
        $tenant->setHouseNumber('12');
        $tenant->setPostalCode('27568');
        $tenant->setCity('Bremerhaven');
        $tenant->setState('Bremen');
        $tenant->setCountry('DE');
        $tenant->setTaxNumber('75/123/45678');
        $tenant->setVatId('DE123456789');
        $tenant->setCommercialRegister('Amtsgericht Bremen');
        $tenant->setCommercialRegisterNumber('HRB 12345');
        $tenant->setIsVatEnabled(true);
        $tenant->setDefaultVatRate('19.00');
        $tenant->setDefaultCurrency('EUR');
        $tenant->setDefaultLocale('de_DE');
        $tenant->setTimezone('Europe/Berlin');
        $tenant->setInvoiceEmail('rechnung@firma.de');
        $tenant->setSupportEmail('support@firma.de');
        $tenant->setNotificationEmail('info@tuning-demo.de');
        $tenant->setBankName('Musterbank');
        $tenant->setIban('DE02120300000000202051');
        $tenant->setBic('BYLADEM1001');
        $tenant->setAccountHolder('TuningFlow Demo Werkstatt GmbH');
        $tenant->setPrimaryColor('#111931');
        $tenant->setSecondaryColor('#b4e600');
        $tenant->setInvoicePrefix('RE');
        $tenant->setDefaultPaymentDueDays(7);
        $tenant->setInvoicePaymentTerms('Zahlbar innerhalb von 7 Tagen ohne Abzug.');
        $tenant->setInvoiceFooterText('Vielen Dank für Ihren Auftrag.');

        $crmModule = $manager->getRepository(Module::class)->findOneBy(['key' => 'crm_core']);
        $this->ensureTenantModule($manager, $tenant, $crmModule);

        foreach (['billing', 'vehicle_api', 'website_widget', 'payments', 'communication', 'catalog', 'analytics'] as $moduleKey) {
            $mod = $manager->getRepository(Module::class)->findOneBy(['key' => $moduleKey]);
            $this->ensureTenantModule($manager, $tenant, $mod);
        }

        $activityLog = new ActivityLog();
        $activityLog->setTenant($tenant);
        $activityLog->setAction('tenant.created');
        $activityLog->setEntityType('Tenant');
        $activityLog->setEntityId((string) $tenant->getId());
        $activityLog->setContext(['source' => 'fixtures']);
        $manager->persist($activityLog);

        // ----------------------------------------------------------------
        // Catalog Categories / Tags / Items
        // ----------------------------------------------------------------
        $catalogCategories = [];
        foreach ([
            'Chiptuning',
            'Getriebeoptimierung',
            'Diagnose',
            'Dyno',
            'Zusatzoptionen',
            'Pakete',
            'Hardware',
        ] as $index => $categoryName) {
            $category = new CatalogCategory();
            $category->setTenant($tenant);
            $category->setName($categoryName);
            $category->setSlug(strtolower(str_replace([' ', '&'], ['-', 'and'], $categoryName)));
            $category->setSortOrder($index + 1);
            $manager->persist($category);
            $catalogCategories[$categoryName] = $category;
        }

        foreach ([
            ['Bestseller', 'bestseller', '#16a34a'],
            ['Stage 1', 'stage-1', '#2563eb'],
            ['Eco', 'eco', '#0891b2'],
            ['Performance', 'performance', '#dc2626'],
            ['Aktion', 'aktion', '#d97706'],
        ] as [$name, $slug, $color]) {
            $tag = new CatalogTag();
            $tag->setTenant($tenant);
            $tag->setName($name);
            $tag->setSlug($slug);
            $tag->setColor($color);
            $manager->persist($tag);
        }

        $catalogItems = [
            ['KA-2026-0001', CatalogItem::TYPE_SERVICE, 'Stage 1 Optimierung', 'stage-1-optimierung', '120.00', '499.00', null, 'Chiptuning', CatalogItem::VISIBILITY_WIDGET, true],
            ['KA-2026-0002', CatalogItem::TYPE_SERVICE, 'Stage 2 Optimierung', 'stage-2-optimierung', '180.00', '799.00', null, 'Chiptuning', CatalogItem::VISIBILITY_INTERNAL, false],
            ['KA-2026-0003', CatalogItem::TYPE_SERVICE, 'Eco-Tuning', 'eco-tuning', '90.00', '349.00', null, 'Chiptuning', CatalogItem::VISIBILITY_PUBLIC, true],
            ['KA-2026-0004', CatalogItem::TYPE_SERVICE, 'Vmax-Aufhebung', 'vmax-aufhebung', '45.00', '199.00', null, 'Zusatzoptionen', CatalogItem::VISIBILITY_WIDGET, true],
            ['KA-2026-0005', CatalogItem::TYPE_SERVICE, 'DSG Optimierung', 'dsg-optimierung', '80.00', '249.00', null, 'Getriebeoptimierung', CatalogItem::VISIBILITY_WIDGET, true],
            ['KA-2026-0006', CatalogItem::TYPE_ADDON, 'Dyno Messung vorher/nachher', 'dyno-messung-vorher-nachher', '40.00', '149.00', null, 'Dyno', CatalogItem::VISIBILITY_WIDGET, true],
            ['KA-2026-0007', CatalogItem::TYPE_SERVICE, 'Diagnose & Softwarecheck', 'diagnose-softwarecheck', '35.00', '129.00', null, 'Diagnose', CatalogItem::VISIBILITY_PUBLIC, false],
            ['KA-2026-0008', CatalogItem::TYPE_FEE, 'Express-Termin', 'express-termin', '0.00', '99.00', null, 'Zusatzoptionen', CatalogItem::VISIBILITY_WIDGET, true],
        ];

        foreach ($catalogItems as [$itemNumber, $type, $name, $slug, $purchasePrice, $regularPrice, $salePrice, $categoryName, $visibility, $bookable]) {
            $item = new CatalogItem();
            $item->setTenant($tenant);
            $item->setItemNumber($itemNumber);
            $item->setType($type);
            $item->setName($name);
            $item->setSlug($slug);
            $item->setStatus(CatalogItem::STATUS_ACTIVE);
            $item->setVisibility($visibility);
            $item->setCategory($catalogCategories[$categoryName] ?? null);
            $item->setPurchasePriceNet($purchasePrice);
            $item->setRegularPriceNet($regularPrice);
            $item->setSalePriceNet($salePrice);
            $item->setTaxRate($tenant->getDefaultVatRate());
            $item->setCurrency($tenant->getDefaultCurrency());
            $item->setRequiresVehicle(true);
            $item->setIsBookable($bookable);
            $item->setIsFeatured(in_array($name, ['Stage 1 Optimierung', 'DSG Optimierung', 'Dyno Messung vorher/nachher'], true));
            $item->setShortDescription($name . ' fuer ausgewaehlte Fahrzeuge');
            $manager->persist($item);
        }

        // ----------------------------------------------------------------
        // Users
        // ----------------------------------------------------------------
        $admin = $manager->getRepository(User::class)->findOneBy(['email' => 'haendler@demo.de']) ?? new User();
        $admin->setEmail('haendler@demo.de');
        $admin->setFirstName('Max');
        $admin->setLastName('Mustermann');
        $admin->setRoles([User::ROLE_TENANT_ADMIN]);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'demo1234'));
        $admin->setTenant($tenant);
        $admin->setPhone('+49 89 123456789');
        $admin->setMobile('+49 170 987654321');
        $admin->setPosition('Geschäftsführer');
        $admin->setLocale('de_DE');
        $admin->setTimezone('Europe/Berlin');
        $manager->persist($admin);

        $staff = $manager->getRepository(User::class)->findOneBy(['email' => 'mitarbeiter@demo.de']) ?? new User();
        $staff->setEmail('mitarbeiter@demo.de');
        $staff->setFirstName('Lisa');
        $staff->setLastName('Hoffmann');
        $staff->setRoles([User::ROLE_TENANT_USER]);
        $staff->setPassword($this->passwordHasher->hashPassword($staff, 'demo1234'));
        $staff->setTenant($tenant);
        $staff->setPhone('+49 89 123456780');
        $staff->setPosition('Tuning-Techniker');
        $staff->setLocale('de_DE');
        $staff->setTimezone('Europe/Berlin');
        $manager->persist($staff);

        // ----------------------------------------------------------------
        // Customers
        // ----------------------------------------------------------------
        $c1 = new Customer();
        $c1->setTenant($tenant)->setCustomerNumber('KD-2026-0001')->setCustomerType('private')
            ->setSalutation('mr')->setFirstName('Max')->setLastName('Müller')
            ->setEmail('max@example.com')->setPhone('+49 471 987654')->setMobile('+49 171 3332221')
            ->setCity('Bremerhaven')->setZip('27570')->setStreet('Kundenstraße')->setHouseNumber('5')
            ->setCountry('DE')->setPreferredContactMethod('phone')
            ->setTags(['stammkunde', 'vip']);
        $manager->persist($c1);

        $c2 = new Customer();
        $c2->setTenant($tenant)->setCustomerNumber('KD-0002')->setCustomerType('private')
            ->setSalutation('mr')->setFirstName('Klaus')->setLastName('Richter')
            ->setEmail('k.richter@example.de')->setPhone('0162 8877665')
            ->setCity('Stuttgart')->setZip('70173')->setStreet('Königstraße')->setHouseNumber('55')
            ->setCountry('DE');
        $manager->persist($c2);

        $c3 = new Customer();
        $c3->setTenant($tenant)->setCustomerNumber('KD-0003')->setCustomerType('private')
            ->setSalutation('mr')->setFirstName('Michael')->setLastName('Braun')
            ->setEmail('m.braun@example.de')->setPhone('0170 3344556')
            ->setCity('Hamburg')->setZip('20095')->setStreet('Mönckebergstr.')->setHouseNumber('7')
            ->setCountry('DE');
        $manager->persist($c3);

        $c4 = new Customer();
        $c4->setTenant($tenant)->setCustomerNumber('KD-0004')->setCustomerType('private')
            ->setSalutation('mrs')->setFirstName('Sarah')->setLastName('Keller')
            ->setEmail('sarah.keller@example.de')->setPhone('0173 9988776')
            ->setCity('Berlin')->setZip('10115')->setStreet('Unter den Linden')->setHouseNumber('10')
            ->setCountry('DE');
        $manager->persist($c4);

        $c5 = new Customer();
        $c5->setTenant($tenant)->setCustomerNumber('KD-0005')->setCustomerType('private')
            ->setSalutation('mr')->setFirstName('Peter')->setLastName('Wagner')
            ->setEmail('p.wagner@example.de')->setPhone('0160 1122334')
            ->setCity('Frankfurt')->setZip('60311')->setStreet('Zeil')->setHouseNumber('42')
            ->setCountry('DE')
            ->setNotes('Premium-Kunde. Porsche-Enthusiast, sehr technikaffin.')
            ->setTags(['premium', 'porsche']);
        $manager->persist($c5);

        // ----------------------------------------------------------------
        // Vehicles
        // ----------------------------------------------------------------
        $v1 = new Vehicle();
        $v1->setTenant($tenant)->setCustomer($c1)
            ->setBrand('Audi')->setModel('A6')->setGeneration('C8')->setSeries('4G')
            ->setEngine('3.0 TDI')->setYear(2021)->setLicensePlate('BHV-TF-100')
            ->setFirstRegistration(new \DateTimeImmutable('2021-04-15'))
            ->setEngineCode('DDVB')->setEngineDisplacement(2967)
            ->setFuelType('diesel')->setGearboxType('automatic')->setDriveType('quattro')
            ->setEmissionStandard('Euro 6')->setEmissionClass('Euro 6d')
            ->setStockHp(286)->setStockNm(620)
            ->setTunedHp(340)->setTunedNm(720)
            ->setStage('stage_1')->setServiceType('chiptuning')
            ->setEcuManufacturer('Bosch')->setEcuType('MD1')->setEcuSoftwareVersion('1.0')
            ->setMileage(85000)->setVin('WAUZZZF28MN123456');
        $manager->persist($v1);

        $v2 = new Vehicle();
        $v2->setTenant($tenant)->setCustomer($c2)
            ->setMake('BMW')->setModel('M3 F80')->setGeneration('F80')
            ->setYear(2017)->setLicensePlate('S-KR 8820')
            ->setEngineCode('S55B30A')->setEngineDisplacement(2979)
            ->setFuelType('Benzin')->setGearboxType('DCT 7-Gang')
            ->setHorsePower(431)->setTorqueNm(550)
            ->setTunedHp(500)->setTunedNm(620)
            ->setStage('stage2')->setServiceType('Bench-Tuning')
            ->setEcuType('Siemens MSD87')->setEmissionStandard('Euro 6')
            ->setMileage(42000);
        $manager->persist($v2);

        $v3 = new Vehicle();
        $v3->setTenant($tenant)->setCustomer($c3)
            ->setMake('Audi')->setModel('RS3 Sportback')->setGeneration('8V FL')
            ->setYear(2018)->setLicensePlate('HH-MB 2200')
            ->setEngineCode('DAZA')->setEngineDisplacement(2480)
            ->setFuelType('Benzin')->setGearboxType('S tronic 7-Gang')
            ->setHorsePower(400)->setTorqueNm(480)
            ->setStage('stage1')->setServiceType('OBD-Tuning')
            ->setEcuType('Bosch MED17.1.1')
            ->setMileage(31000);
        $manager->persist($v3);

        $v4 = new Vehicle();
        $v4->setTenant($tenant)->setCustomer($c4)
            ->setMake('Mercedes-AMG')->setModel('A45 S')->setGeneration('W177')
            ->setYear(2021)->setLicensePlate('B-SK 4510')
            ->setEngineCode('M139')->setEngineDisplacement(1991)
            ->setFuelType('Benzin')->setGearboxType('DCT 8-Gang')
            ->setHorsePower(421)->setTorqueNm(500)
            ->setMileage(12000);
        $manager->persist($v4);

        $v5 = new Vehicle();
        $v5->setTenant($tenant)->setCustomer($c5)
            ->setMake('Porsche')->setModel('911 Turbo S')->setGeneration('992')
            ->setYear(2022)->setLicensePlate('F-PW 911')
            ->setEngineCode('9A2.50')->setEngineDisplacement(3745)
            ->setFuelType('Benzin')->setGearboxType('PDK 8-Gang')
            ->setHorsePower(650)->setTorqueNm(800)
            ->setTunedHp(720)->setTunedNm(870)
            ->setStage('stage1')->setServiceType('OBD-Tuning')
            ->setMileage(8500);
        $manager->persist($v5);

        $v6 = new Vehicle();
        $v6->setTenant($tenant)->setCustomer($c1)
            ->setMake('Ford')->setModel('Focus ST Mk4')
            ->setYear(2020)->setLicensePlate('M-HS 5678')
            ->setEngineCode('EcoBoost 2.3')->setEngineDisplacement(2261)
            ->setFuelType('Benzin')->setHorsePower(280)->setTorqueNm(420)
            ->setMileage(24000);
        $manager->persist($v6);

        // ----------------------------------------------------------------
        // Leads
        // ----------------------------------------------------------------
        $l1 = new Lead();
        $l1->setTenant($tenant)->setFirstName('Anna')->setLastName('Maier')
            ->setEmail('anna.maier@example.de')->setPhone('0170 9876543')
            ->setSource('Website')->setStatus(LeadStatus::New)
            ->setPriority('high')->setBudget('800.00')
            ->setPreferredContactMethod('email')
            ->setNotes('Interessiert an Stage 2 für ihren Audi A3 8V. Hat konkrete Leistungsvorstellungen.')
            ->setNextFollowUpAt(new \DateTimeImmutable('+2 days'));
        $manager->persist($l1);

        $l2 = new Lead();
        $l2->setTenant($tenant)->setFirstName('Tom')->setLastName('Weber')
            ->setEmail('tom.weber@example.de')->setPhone('0175 1234567')
            ->setSource('Empfehlung')->setStatus(LeadStatus::Contacted)
            ->setPriority('medium')->setBudget('600.00')
            ->setPreferredContactMethod('phone')
            ->setNotes('Empfehlung von Hans Schmidt. Sucht Stage 1 für VW Polo GTI.')
            ->setCustomer($c1)
            ->setLastContactAt(new \DateTimeImmutable('-2 days'))
            ->setNextFollowUpAt(new \DateTimeImmutable('+5 days'));
        $manager->persist($l2);

        $l3 = new Lead();
        $l3->setTenant($tenant)->setFirstName('Felix')->setLastName('Zimmermann')
            ->setEmail('f.zimmermann@example.de')->setPhone('0163 5544332')
            ->setSource('Instagram')->setStatus(LeadStatus::Qualified)
            ->setPriority('high')->setBudget('1500.00')
            ->setPreferredContactMethod('whatsapp')
            ->setNotes('BMW M4 Competition. Sehr interessiert an Stage 2 mit Downpipe. Budget vorhanden.')
            ->setLastContactAt(new \DateTimeImmutable('-1 day'))
            ->setNextFollowUpAt(new \DateTimeImmutable('+1 day'));
        $manager->persist($l3);

        $l4 = new Lead();
        $l4->setTenant($tenant)->setFirstName('Konrad')->setLastName('Neumann')
            ->setEmail('k.neumann@example.de')->setPhone('0151 6677889')
            ->setSource('Google')->setStatus(LeadStatus::Converted)
            ->setPriority('medium')->setBudget('700.00')
            ->setConvertedCustomer($c3)
            ->setConvertedVehicle($v3)
            ->setConvertedAt(new \DateTimeImmutable('-10 days'))
            ->setLastContactAt(new \DateTimeImmutable('-10 days'));
        $manager->persist($l4);

        $l5 = new Lead();
        $l5->setTenant($tenant)->setFirstName('Lena')->setLastName('Fischer')
            ->setEmail('lena.fischer@example.de')->setPhone('0162 9988771')
            ->setSource('Facebook')->setStatus(LeadStatus::Lost)
            ->setPriority('low')
            ->setLostReason('Kunde hat sich für günstigeren Anbieter entschieden.')
            ->setLastContactAt(new \DateTimeImmutable('-7 days'));
        $manager->persist($l5);

        $l6 = new Lead();
        $l6->setTenant($tenant)->setFirstName('Jonas')->setLastName('Bauer')
            ->setEmail('j.bauer@example.de')->setPhone('0160 7766554')
            ->setSource('Messe')->setStatus(LeadStatus::New)
            ->setPriority('medium')->setBudget('950.00')
            ->setNotes('Hat am Stand Interesse gezeigt. Seat Leon Cupra ST, Stage 1.');
        $manager->persist($l6);

        // ----------------------------------------------------------------
        // Quotes
        // ----------------------------------------------------------------
        $q1 = new Quote();
        $q1->setTenant($tenant)->setCustomer($c2)->setVehicle($v2)
            ->setQuoteNumber('AN-2026-0001')
            ->setStatus(QuoteStatus::Draft)
            ->setCurrency('EUR')
            ->setValidUntil(new \DateTimeImmutable('+14 days'))
            ->setIntroText('Vielen Dank für Ihre Anfrage.')
            ->setTermsText('Die angegebenen Leistungswerte sind Richtwerte.')
            ->setFooterText('Angebot freibleibend bis zum angegebenen Datum.');
        $qi1a = new QuoteItem();
        $qi1a->setDescription('Stage 2 Softwareoptimierung BMW M3 F80')->setQuantity('1.00')->setUnitPrice('1290.00')->setPosition(1);
        $q1->addItem($qi1a);
        $qi1b = new QuoteItem();
        $qi1b->setDescription('Downpipe Sport 200 Zellen')->setQuantity('1.00')->setUnitPrice('380.00')->setPosition(2);
        $q1->addItem($qi1b);
        $qi1c = new QuoteItem();
        $qi1c->setDescription('Intercooler-Upgrade BMW F80')->setQuantity('1.00')->setUnitPrice('650.00')->setPosition(3);
        $q1->addItem($qi1c);
        $q1->recalculateTotals();
        $manager->persist($q1);

        $q2 = new Quote();
        $q2->setTenant($tenant)->setCustomer($c1)->setVehicle($v1)
            ->setQuoteNumber('AN-2026-0002')
            ->setStatus(QuoteStatus::Sent)
            ->setValidUntil(new \DateTimeImmutable('+14 days'))
            ->setNotes('Stage 1 OBD-Tuning für VW Golf 7 GTI.');
        $qi2a = new QuoteItem();
        $qi2a->setDescription('Stage 1 Softwareoptimierung VW Golf 7 GTI EA888')->setQuantity('1.00')->setUnitPrice('590.00')->setPosition(1);
        $q2->addItem($qi2a);
        $qi2b = new QuoteItem();
        $qi2b->setDescription('ECU-Backup und Originaldaten-Sicherung')->setQuantity('1.00')->setUnitPrice('49.00')->setPosition(2);
        $q2->addItem($qi2b);
        $q2->recalculateTotals();
        $manager->persist($q2);

        $q3 = new Quote();
        $q3->setTenant($tenant)->setCustomer($c3)->setVehicle($v3)
            ->setQuoteNumber('AN-2026-0003')
            ->setStatus(QuoteStatus::Accepted)
            ->setValidUntil(new \DateTimeImmutable('+7 days'))
            ->setNotes('Audi RS3 Stage 1, Kunde hat Angebot telefonisch bestätigt.');
        $qi3a = new QuoteItem();
        $qi3a->setDescription('Stage 1 Softwareoptimierung Audi RS3 8V DAZA')->setQuantity('1.00')->setUnitPrice('690.00')->setPosition(1);
        $q3->addItem($qi3a);
        $q3->recalculateTotals();
        $manager->persist($q3);

        $q4 = new Quote();
        $q4->setTenant($tenant)->setCustomer($c4)->setVehicle($v4)
            ->setQuoteNumber('AN-2026-0004')
            ->setStatus(QuoteStatus::Rejected)
            ->setValidUntil(new \DateTimeImmutable('-5 days'))
            ->setNotes('Kundin hat sich nach Preisverhandlung dagegen entschieden.');
        $qi4a = new QuoteItem();
        $qi4a->setDescription('Stage 1 Softwareoptimierung Mercedes A45 S M139')->setQuantity('1.00')->setUnitPrice('890.00')->setPosition(1);
        $q4->addItem($qi4a);
        $q4->recalculateTotals();
        $manager->persist($q4);

        // ----------------------------------------------------------------
        // Orders
        // ----------------------------------------------------------------
        $o1 = new Order();
        $o1->setTenant($tenant)->setCustomer($c1)->setVehicle($v1)->setQuote($q2)
            ->setOrderNumber('AU-2026-0001')
            ->setStatus(OrderStatus::Pending)
            ->setPaymentStatus(PaymentStatus::Open)
            ->setCurrency('EUR')
            ->setTotalNet('639.00')->setTotalGross('760.41')
            ->setAssignedUser($admin)
            ->setScheduledAt(new \DateTimeImmutable('+3 days'))
            ->setInternalNotes('ECU-Backup erstellt, Stage 1 OBD aufgespielt. Leistungsmessung: 308 PS / 418 Nm.')
            ->setCustomerNotes('Fahrzeug abholbereit. Bitte Werkstattbericht mitnehmen.');
        $manager->persist($o1);

        $o2 = new Order();
        $o2->setTenant($tenant)->setCustomer($c2)->setVehicle($v2)->setQuote($q1)
            ->setOrderNumber('AU-2026-0002')
            ->setStatus(OrderStatus::InProgress)
            ->setPaymentStatus(PaymentStatus::DepositPaid)
            ->setTotalNet('2320.00')->setTotalGross('2760.80')
            ->setAssignedUser($staff)
            ->setScheduledAt(new \DateTimeImmutable('+2 days'))
            ->setInternalNotes('Downpipe bereits eingebaut. Software-Abstimmung läuft.')
            ->setCustomerNotes('Voraussichtliche Fertigstellung: übermorgen.');
        $manager->persist($o2);

        $o3 = new Order();
        $o3->setTenant($tenant)->setCustomer($c3)->setVehicle($v3)->setQuote($q3)
            ->setOrderNumber('AU-2026-0003')
            ->setStatus(OrderStatus::Pending)
            ->setPaymentStatus(PaymentStatus::Open)
            ->setTotalNet('690.00')->setTotalGross('821.10')
            ->setScheduledAt(new \DateTimeImmutable('+7 days'));
        $manager->persist($o3);

        // ----------------------------------------------------------------
        // Appointments
        // ----------------------------------------------------------------
        $a1 = new Appointment();
        $a1->setTenant($tenant)->setCustomer($c1)->setVehicle($v1)
            ->setTitle('Fahrzeugabgabe VW Golf 7 GTI — Hans Schmidt')
            ->setType(AppointmentType::VehicleDropoff)
            ->setStatus(AppointmentStatus::Confirmed)
            ->setScheduledAt(new \DateTimeImmutable('tomorrow 09:00'))
            ->setEndsAt(new \DateTimeImmutable('tomorrow 09:30'))
            ->setDurationMinutes(30)
            ->setLocation('Werkstatt München, Einfahrt A')
            ->setDescription('Fahrzeug zur Stage 1 Abstimmung. Schlüssel und Fahrzeugschein mitbringen.')
            ->setAssignedUser($admin)
            ->setOrder($o1)
            ->setNotes('Schlüssel beim Empfang abgeben.');
        $manager->persist($a1);

        $a2 = new Appointment();
        $a2->setTenant($tenant)->setCustomer($c2)->setVehicle($v2)
            ->setTitle('Chiptuning-Termin BMW M3 F80 — Klaus Richter')
            ->setType(AppointmentType::TuningSession)
            ->setStatus(AppointmentStatus::Confirmed)
            ->setScheduledAt(new \DateTimeImmutable('+3 days 10:00'))
            ->setEndsAt(new \DateTimeImmutable('+3 days 14:00'))
            ->setDurationMinutes(240)
            ->setLocation('Rollenprüfstand, Halle 2')
            ->setDescription('Stage 2 Abstimmung. Downpipe bereits verbaut.')
            ->setAssignedUser($staff)
            ->setOrder($o2)
            ->setNotes('Bitte Rollenprüfstand ab 08:30 Uhr reservieren.');
        $manager->persist($a2);

        $a3 = new Appointment();
        $a3->setTenant($tenant)->setCustomer($c3)
            ->setTitle('Beratungsgespräch Audi RS3 — Michael Braun')
            ->setType(AppointmentType::Consultation)
            ->setStatus(AppointmentStatus::Scheduled)
            ->setScheduledAt(new \DateTimeImmutable('+1 week 14:00'))
            ->setDurationMinutes(60)
            ->setAssignedUser($admin)
            ->setOrder($o3);
        $manager->persist($a3);

        $a4 = new Appointment();
        $a4->setTenant($tenant)->setLead($l3)
            ->setTitle('Telefonat Qualifizierung Felix Zimmermann')
            ->setType(AppointmentType::PhoneCall)
            ->setStatus(AppointmentStatus::Completed)
            ->setScheduledAt(new \DateTimeImmutable('-1 day 11:00'))
            ->setDurationMinutes(20)
            ->setAssignedUser($admin)
            ->setNotes('Lead qualifiziert. BMW M4 Competition, Stage 2. Angebot wird erstellt.');
        $manager->persist($a4);

        $a5 = new Appointment();
        $a5->setTenant($tenant)->setCustomer($c1)->setVehicle($v1)
            ->setTitle('Nachkontrolle Golf 7 GTI nach Stage 1')
            ->setType(AppointmentType::FollowUpCheck)
            ->setStatus(AppointmentStatus::Scheduled)
            ->setScheduledAt(new \DateTimeImmutable('+3 weeks 09:30'))
            ->setDurationMinutes(45)
            ->setAssignedUser($staff)
            ->setNotes('4 Wochen nach Stage 1. Fahrzeug auf Normalbetrieb prüfen.');
        $manager->persist($a5);

        // ----------------------------------------------------------------
        // Notes
        // ----------------------------------------------------------------
        $n1 = new Note();
        $n1->setTenant($tenant)->setAuthor($admin)
            ->setEntityType('Lead')->setEntityId((string) $l1->getId())
            ->setContent('Sehr interessierte Interessentin. Hat Fotos vom Fahrzeug zugeschickt. Audi A3 8P, Stage 2 mit ca. 280 PS gewünscht. Budget vorhanden.')
            ->setIsInternal(false);
        $manager->persist($n1);

        $n2 = new Note();
        $n2->setTenant($tenant)->setAuthor($admin)
            ->setEntityType('Customer')->setEntityId((string) $c1->getId())
            ->setContent('Stammkunde seit 2023. Immer pünktlich und verlässlich. Bereits zwei Fahrzeuge bei uns abgestimmt. Empfiehlt uns aktiv weiter.')
            ->setIsInternal(true);
        $manager->persist($n2);

        $n3 = new Note();
        $n3->setTenant($tenant)->setAuthor($staff)
            ->setEntityType('Order')->setEntityId((string) $o1->getId())
            ->setContent('ECU-Backup erstellt und gesichert. Stage 1 OBD erfolgreich aufgespielt. Leistungsmessung nach Abstimmung: 308 PS / 418 Nm. Kunde sehr zufrieden.')
            ->setIsInternal(true);
        $manager->persist($n3);

        $n4 = new Note();
        $n4->setTenant($tenant)->setAuthor($staff)
            ->setEntityType('Vehicle')->setEntityId((string) $v1->getId())
            ->setContent('Fahrwerk modifiziert (Bilstein B16), kein Serienfahrwerk mehr. Bei Leistungsmessung auf Tieferlegung achten.')
            ->setIsInternal(true);
        $manager->persist($n4);

        $n5 = new Note();
        $n5->setTenant($tenant)->setAuthor($admin)
            ->setEntityType('Quote')->setEntityId((string) $q2->getId())
            ->setContent('Kunde hat telefonisch nach Rabatt gefragt. 5% auf die Software angeboten. Kunde überlegt noch.')
            ->setIsInternal(false);
        $manager->persist($n5);

        // ----------------------------------------------------------------
        // FollowUps
        // ----------------------------------------------------------------
        $f1 = new FollowUp();
        $f1->setTenant($tenant)->setAssignedTo($admin)->setLead($l1)
            ->setTitle('Angebot nachfassen — Anna Maier')
            ->setDescription('Hat nach Angebot für Audi A3 Stage 2 gefragt. Angebot vorbereiten und versenden.')
            ->setPriority('high')
            ->setDueAt(new \DateTimeImmutable('+2 days'));
        $manager->persist($f1);

        $f2 = new FollowUp();
        $f2->setTenant($tenant)->setAssignedTo($admin)->setLead($l3)
            ->setTitle('Angebot erstellen — Felix Zimmermann BMW M4')
            ->setDescription('Qualifizierung abgeschlossen. Angebot für Stage 2 + Downpipe erstellen und zusenden.')
            ->setPriority('high')
            ->setDueAt(new \DateTimeImmutable('-3 days'));
        $manager->persist($f2);

        $f3 = new FollowUp();
        $f3->setTenant($tenant)->setAssignedTo($staff)->setCustomer($c2)
            ->setTitle('Kundenzufriedenheit nach Tuning prüfen — Klaus Richter')
            ->setDescription('2 Wochen nach Fertigstellung des BMW M3 anrufen. Erfahrungsbericht einholen.')
            ->setPriority('medium')
            ->setDueAt(new \DateTimeImmutable('+10 days'));
        $manager->persist($f3);

        $f4 = new FollowUp();
        $f4->setTenant($tenant)->setAssignedTo($admin)
            ->setEntityType('Order')->setEntityId((string) $o2->getId())
            ->setTitle('Fahrzeugabholung koordinieren — AU-2026-0002')
            ->setDescription('Kunden über Fertigstellung informieren und Abholtermin vereinbaren.')
            ->setPriority('high')
            ->setDueAt(new \DateTimeImmutable('+3 days'));
        $manager->persist($f4);

        $f5 = new FollowUp();
        $f5->setTenant($tenant)->setAssignedTo($staff)->setLead($l6)
            ->setTitle('Erstkontakt Jonas Bauer — Seat Leon Cupra')
            ->setDescription('Neuer Lead von der Messe. Telefonisch kontaktieren und Fahrzeugdaten erfragen.')
            ->setPriority('medium')
            ->setDueAt(new \DateTimeImmutable('+1 day'));
        $manager->persist($f5);

        // ----------------------------------------------------------------
        // CommunicationLogs
        // ----------------------------------------------------------------
        $cl1 = new CommunicationLog();
        $cl1->setTenant($tenant)->setCreatedBy($admin)->setLead($l1)
            ->setChannel('email')->setDirection('outgoing')
            ->setSubject('Ihre Anfrage — Stage 2 Audi A3')
            ->setMessage('Sehr geehrte Frau Maier, vielen Dank für Ihre Anfrage. Wir werden Ihnen in den nächsten 1-2 Werktagen ein individuelles Angebot zusenden. Bei Fragen stehen wir gerne zur Verfügung.')
            ->setStatus('sent');
        $manager->persist($cl1);

        $cl2 = new CommunicationLog();
        $cl2->setTenant($tenant)->setCreatedBy($admin)->setCustomer($c1)
            ->setChannel('phone')->setDirection('incoming')
            ->setSubject('Terminvereinbarung Fahrzeugabgabe Golf 7')
            ->setMessage('Herr Schmidt hat angerufen und Termin für morgen 09:00 Uhr bestätigt. Fahrzeug kommt zur Stage 1 Abstimmung. Schlüssel und Fahrzeugschein mitbringen.')
            ->setStatus('sent');
        $manager->persist($cl2);

        $cl3 = new CommunicationLog();
        $cl3->setTenant($tenant)->setCreatedBy($staff)->setCustomer($c2)->setOrder($o2)
            ->setChannel('internal')->setDirection('internal')
            ->setSubject('Statusupdate Auftrag AU-2026-0002 — BMW M3 F80')
            ->setMessage('Downpipe eingebaut, Intercooler montiert. Fahrzeug steht auf dem Rollenprüfstand. Software-Abstimmung beginnt morgen früh ab 08:00 Uhr.')
            ->setStatus('sent');
        $manager->persist($cl3);

        $cl4 = new CommunicationLog();
        $cl4->setTenant($tenant)->setCreatedBy($admin)->setCustomer($c1)->setOrder($o1)
            ->setChannel('email')->setDirection('outgoing')
            ->setSubject('Ihr Fahrzeug ist abholbereit — Golf 7 GTI Stage 1')
            ->setMessage('Sehr geehrter Herr Schmidt, Ihr VW Golf 7 GTI ist nach der Stage 1 Optimierung abholbereit. Erreichte Werte: 308 PS / 418 Nm. Vielen Dank für Ihr Vertrauen!')
            ->setStatus('sent');
        $manager->persist($cl4);

        // ----------------------------------------------------------------
        // Invoice Number Range
        // ----------------------------------------------------------------
        $range = new InvoiceNumberRange();
        $range->setTenant($tenant)->setYear(2026)->setPrefix('RE')->setNextNumber(3)->setPadding(4);
        $manager->persist($range);

        // ----------------------------------------------------------------
        // Vehicle API Connection
        // ----------------------------------------------------------------
        $vehicleApiConnection = new VehicleApiConnection();
        $vehicleApiConnection->setTenant($tenant);
        $vehicleApiConnection->setBaseUrl('https://verwaltung.tuningfux.de');
        $vehicleApiConnection->setTokenId('DEMO_TOKEN_ID');
        $vehicleApiConnection->setApiTokenEncrypted('DEMO_ENCRYPTED_TOKEN_PLACEHOLDER');
        $vehicleApiConnection->setContextKey(null);
        $vehicleApiConnection->setPoolKey(null);
        $vehicleApiConnection->setStatus(VehicleApiConnection::STATUS_NOT_CONFIGURED);
        $vehicleApiConnection->setIsActive(false);
        $manager->persist($vehicleApiConnection);

        foreach ([
            ['chiptuning', 'Chiptuning'],
            ['eco', 'Eco'],
            ['vmax', 'VMax'],
            ['dsg', 'DSG'],
            ['dtc', 'DTC'],
            ['agr_off', 'AGR OFF'],
            ['dpf_off', 'DPF OFF'],
            ['adblue_off', 'AdBlue OFF'],
            ['diagnose', 'Diagnose'],
            ['dyno', 'Leistungspruefstand'],
        ] as $index => [$key, $name]) {
            $serviceType = new ServiceType();
            $serviceType->setTenant(null);
            $serviceType->setKey($key);
            $serviceType->setName($name);
            $serviceType->setSortOrder($index + 1);
            $serviceType->setIsActive(true);
            $manager->persist($serviceType);
        }

        // ----------------------------------------------------------------
        // Invoices
        // ----------------------------------------------------------------
        // Invoice 1 — paid, from completed order
        $inv1 = new Invoice();
        $inv1->setTenant($tenant)->setCustomer($c1)->setVehicle($v1)->setOrder($o1)->setCreatedBy($admin);
        $inv1->setInvoiceNumber('RE-2026-0001');
        $inv1->setStatus(InvoiceStatus::Paid);
        $inv1->setPaymentStatus(PaymentStatus::Paid);
        $inv1->setInvoiceDate(new \DateTimeImmutable('-4 days'));
        $inv1->setDueDate(new \DateTimeImmutable('+10 days'));
        $inv1->setCustomerNameSnapshot($c1->getFullName());
        $inv1->setCustomerEmailSnapshot($c1->getEmail());
        $inv1->setCustomerAddressSnapshot($c1->getFullName() . "\n" . $c1->getStreet() . ' ' . $c1->getHouseNumber() . "\n" . $c1->getZip() . ' ' . $c1->getCity());
        $inv1->setVehicleSnapshot(['make' => $v1->getMake(), 'model' => $v1->getModel(), 'year' => $v1->getYear(), 'licensePlate' => $v1->getLicensePlate()]);
        $inv1->setTenantCompanySnapshot(['name' => $tenant->getName(), 'vatId' => $tenant->getVatId(), 'taxNumber' => $tenant->getTaxNumber()]);
        $inv1->setTenantAddressSnapshot(['street' => $tenant->getStreet(), 'houseNumber' => $tenant->getHouseNumber(), 'postalCode' => $tenant->getPostalCode(), 'city' => $tenant->getCity()]);
        $inv1->setTenantTaxSnapshot(['vatId' => $tenant->getVatId(), 'taxNumber' => $tenant->getTaxNumber(), 'isVatEnabled' => $tenant->isVatEnabled(), 'defaultVatRate' => $tenant->getDefaultVatRate()]);
        $inv1->setTenantBankSnapshot(['bankName' => $tenant->getBankName(), 'iban' => $tenant->getIban(), 'bic' => $tenant->getBic(), 'accountHolder' => $tenant->getAccountHolder()]);
        $inv1->setFooterText($tenant->getInvoiceFooterText());
        $inv1->setTermsText($tenant->getInvoicePaymentTerms());
        $inv1->setSentAt(new \DateTimeImmutable('-4 days'));
        $inv1->setPaidAt(new \DateTimeImmutable('-2 days'));
        $manager->persist($inv1);

        $ii1a = new InvoiceItem();
        $ii1a->setInvoice($inv1)->setTitle('Stage 1 Softwareoptimierung VW Golf 7 GTI')->setQuantity('1.00')->setUnitPriceNet('499.00')->setTaxRate('19.00')->setSortOrder(1);
        $ii1a->calculateTotals();
        $manager->persist($ii1a);
        $inv1->addItem($ii1a);

        $ii1b = new InvoiceItem();
        $ii1b->setInvoice($inv1)->setTitle('Fahrzeugdiagnose & Rollenprüfstand')->setQuantity('1.00')->setUnitPriceNet('140.00')->setTaxRate('19.00')->setSortOrder(2);
        $ii1b->calculateTotals();
        $manager->persist($ii1b);
        $inv1->addItem($ii1b);

        $inv1->recalculateTotals();

        // Invoice 2 — sent, awaiting payment
        $inv2 = new Invoice();
        $inv2->setTenant($tenant)->setCustomer($c3)->setVehicle($v3)->setCreatedBy($admin);
        $inv2->setInvoiceNumber('RE-2026-0002');
        $inv2->setStatus(InvoiceStatus::Sent);
        $inv2->setPaymentStatus(PaymentStatus::Open);
        $inv2->setInvoiceDate(new \DateTimeImmutable('-1 day'));
        $inv2->setDueDate(new \DateTimeImmutable('+13 days'));
        $inv2->setCustomerNameSnapshot($c3->getFullName());
        $inv2->setCustomerEmailSnapshot($c3->getEmail());
        $inv2->setCustomerAddressSnapshot($c3->getFullName() . "\n" . $c3->getStreet() . ' ' . $c3->getHouseNumber() . "\n" . $c3->getZip() . ' ' . $c3->getCity());
        $inv2->setVehicleSnapshot(['make' => $v3->getMake(), 'model' => $v3->getModel(), 'year' => $v3->getYear(), 'licensePlate' => $v3->getLicensePlate()]);
        $inv2->setTenantCompanySnapshot(['name' => $tenant->getName(), 'vatId' => $tenant->getVatId()]);
        $inv2->setTenantAddressSnapshot(['street' => $tenant->getStreet(), 'houseNumber' => $tenant->getHouseNumber(), 'postalCode' => $tenant->getPostalCode(), 'city' => $tenant->getCity()]);
        $inv2->setTenantTaxSnapshot(['vatId' => $tenant->getVatId(), 'taxNumber' => $tenant->getTaxNumber()]);
        $inv2->setTenantBankSnapshot(['bankName' => $tenant->getBankName(), 'iban' => $tenant->getIban(), 'bic' => $tenant->getBic()]);
        $inv2->setFooterText($tenant->getInvoiceFooterText());
        $inv2->setTermsText($tenant->getInvoicePaymentTerms());
        $inv2->setSentAt(new \DateTimeImmutable('-1 day'));
        $manager->persist($inv2);

        $ii2a = new InvoiceItem();
        $ii2a->setInvoice($inv2)->setTitle('Stage 2 Chiptuning Audi TT RS 2.5 TFSI')->setQuantity('1.00')->setUnitPriceNet('590.00')->setTaxRate('19.00')->setSortOrder(1);
        $ii2a->calculateTotals();
        $manager->persist($ii2a);
        $inv2->addItem($ii2a);

        $ii2b = new InvoiceItem();
        $ii2b->setInvoice($inv2)->setTitle('Einbau Downpipe & Sportluftfilter')->setQuantity('1.00')->setUnitPriceNet('100.00')->setTaxRate('19.00')->setSortOrder(2);
        $ii2b->calculateTotals();
        $manager->persist($ii2b);
        $inv2->addItem($ii2b);

        $inv2->recalculateTotals();

        // ----------------------------------------------------------------
        // Platform Billing (Superadmin -> Tenant)
        // ----------------------------------------------------------------
        $professionalPlan = $manager->getRepository(SubscriptionPlan::class)->findOneBy(['key' => 'professional']);
        if ($professionalPlan instanceof SubscriptionPlan) {
            $subscription = new TenantSubscription();
            $subscription->setTenant($tenant);
            $subscription->setPlan($professionalPlan);
            $subscription->setStatus('active');
            $subscription->setBillingInterval('monthly');
            $subscription->setCurrentPeriodStart(new \DateTimeImmutable('first day of this month'));
            $subscription->setCurrentPeriodEnd(new \DateTimeImmutable('last day of this month'));
            $subscription->setNextBillingAt(new \DateTimeImmutable('last day of this month'));
            $subscription->setPriceNet('149.00');
            $subscription->setTaxRate('19.00');
            $subscription->setPriceGross('177.31');
            $subscription->setCurrency('EUR');
            $subscription->setPaymentStatus('open');
            $manager->persist($subscription);

            $saasInvoiceOpen = new SaaSPlatformInvoice();
            $saasInvoiceOpen->setTenant($tenant);
            $saasInvoiceOpen->setSubscription($subscription);
            $saasInvoiceOpen->setInvoiceNumber('TF-2026-0001');
            $saasInvoiceOpen->setStatus('sent');
            $saasInvoiceOpen->setPaymentStatus('open');
            $saasInvoiceOpen->setInvoiceDate(new \DateTimeImmutable('-2 days'));
            $saasInvoiceOpen->setDueDate(new \DateTimeImmutable('+5 days'));
            $saasInvoiceOpen->setCurrency('EUR');
            $saasInvoiceOpen->setCustomerSnapshot([
                'name' => $tenant->getCompanyName() ?? $tenant->getName(),
                'email' => $tenant->getEmail(),
                'address' => [
                    'street' => $tenant->getStreet(),
                    'houseNumber' => $tenant->getHouseNumber(),
                    'postalCode' => $tenant->getPostalCode(),
                    'city' => $tenant->getCity(),
                    'country' => $tenant->getCountry(),
                ],
            ]);
            $manager->persist($saasInvoiceOpen);

            $saasItemOpen = new SaaSPlatformInvoiceItem();
            $saasItemOpen->setInvoice($saasInvoiceOpen);
            $saasItemOpen->setTitle('TuningFlow Professional Paket - April 2026');
            $saasItemOpen->setDescription('Nutzung des TuningFlow CRM Professional Pakets.');
            $saasItemOpen->setQuantity('1.00');
            $saasItemOpen->setUnitPriceNet('149.00');
            $saasItemOpen->setTaxRate('19.00');
            $saasItemOpen->setPeriodStart(new \DateTimeImmutable('first day of this month'));
            $saasItemOpen->setPeriodEnd(new \DateTimeImmutable('last day of this month'));
            $saasItemOpen->calculateTotals();
            $manager->persist($saasItemOpen);
            $saasInvoiceOpen->addItem($saasItemOpen);
            $saasInvoiceOpen->recalculateTotals();

            $saasInvoicePaid = new SaaSPlatformInvoice();
            $saasInvoicePaid->setTenant($tenant);
            $saasInvoicePaid->setSubscription($subscription);
            $saasInvoicePaid->setInvoiceNumber('TF-2026-0002');
            $saasInvoicePaid->setStatus('paid');
            $saasInvoicePaid->setPaymentStatus('paid');
            $saasInvoicePaid->setInvoiceDate(new \DateTimeImmutable('-32 days'));
            $saasInvoicePaid->setDueDate(new \DateTimeImmutable('-20 days'));
            $saasInvoicePaid->setPaidAt(new \DateTimeImmutable('-18 days'));
            $saasInvoicePaid->setCurrency('EUR');
            $saasInvoicePaid->setCustomerSnapshot($saasInvoiceOpen->getCustomerSnapshot());
            $manager->persist($saasInvoicePaid);

            $saasItemPaid = new SaaSPlatformInvoiceItem();
            $saasItemPaid->setInvoice($saasInvoicePaid);
            $saasItemPaid->setTitle('TuningFlow Professional Paket - März 2026');
            $saasItemPaid->setQuantity('1.00');
            $saasItemPaid->setUnitPriceNet('149.00');
            $saasItemPaid->setTaxRate('19.00');
            $saasItemPaid->calculateTotals();
            $manager->persist($saasItemPaid);
            $saasInvoicePaid->addItem($saasItemPaid);
            $saasInvoicePaid->recalculateTotals();

            $payment = new SaaSPlatformPayment();
            $payment->setTenant($tenant);
            $payment->setInvoice($saasInvoicePaid);
            $payment->setProvider('manual');
            $payment->setAmount($saasInvoicePaid->getGrossAmount());
            $payment->setCurrency('EUR');
            $payment->setStatus('paid');
            $payment->setPaidAt(new \DateTimeImmutable('-18 days'));
            $manager->persist($payment);
        }

        $manager->flush();
    }

    private function ensureTenantModule(ObjectManager $manager, Tenant $tenant, ?Module $module): void
    {
        if (!$module instanceof Module) {
            return;
        }

        $existing = $manager->getRepository(TenantModule::class)->findOneBy([
            'tenant' => $tenant,
            'module' => $module,
        ]);

        if (!$existing instanceof TenantModule) {
            $existing = new TenantModule();
            $existing->setTenant($tenant);
            $existing->setModule($module);
            $manager->persist($existing);
        }

        $existing->setIsEnabled(true);
    }
}

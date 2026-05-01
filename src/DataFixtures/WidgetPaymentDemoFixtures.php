<?php

namespace App\DataFixtures;

use App\Entity\Billing\Invoice;
use App\Entity\Billing\Payment;
use App\Entity\Billing\PaymentProviderConnection;
use App\Entity\Billing\PaymentTransaction;
use App\Entity\Core\Module;
use App\Entity\Core\Tenant;
use App\Entity\Core\TenantModule;
use App\Entity\CRM\Lead;
use App\Entity\CRM\Order;
use App\Entity\CRM\Quote;
use App\Entity\Widget\WidgetConfig;
use App\Entity\Widget\WidgetSubmission;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class WidgetPaymentDemoFixtures extends Fixture implements FixtureGroupInterface
{
    public static function getGroups(): array
    {
        return ['demo', 'demo_widget_payments'];
    }

    public function load(ObjectManager $manager): void
    {
        /** @var Tenant|null $tenant */
        $tenant = $manager->getRepository(Tenant::class)->findOneBy(['slug' => 'demo']);
        if (!$tenant instanceof Tenant) {
            return;
        }

        $this->ensureTenantModuleEnabled($manager, $tenant, 'website_widget');
        $this->ensureTenantModuleEnabled($manager, $tenant, 'payments');

        $widgetConfig = $this->ensureWidgetConfig($manager, $tenant);
        $this->seedWidgetSubmissions($manager, $tenant, $widgetConfig);

        $this->ensurePaymentProviderConnections($manager, $tenant);
        $this->seedPaymentsAndTransactions($manager, $tenant);

        $manager->flush();
    }

    private function ensureTenantModuleEnabled(ObjectManager $manager, Tenant $tenant, string $moduleKey): void
    {
        /** @var Module|null $module */
        $module = $manager->getRepository(Module::class)->findOneBy(['key' => $moduleKey]);
        if (!$module instanceof Module) {
            return;
        }

        /** @var TenantModule|null $tenantModule */
        $tenantModule = $manager->getRepository(TenantModule::class)->findOneBy([
            'tenant' => $tenant,
            'module' => $module,
        ]);

        if (!$tenantModule instanceof TenantModule) {
            $tenantModule = new TenantModule();
            $tenantModule->setTenant($tenant);
            $tenantModule->setModule($module);
            $tenantModule->setIsEnabled(true);
            $manager->persist($tenantModule);

            return;
        }

        if (!$tenantModule->isEnabled()) {
            $tenantModule->setIsEnabled(true);
        }
    }

    private function ensureWidgetConfig(ObjectManager $manager, Tenant $tenant): WidgetConfig
    {
        /** @var WidgetConfig|null $config */
        $config = $manager->getRepository(WidgetConfig::class)->findOneBy([
            'tenant' => $tenant,
            'name' => 'Demo Hauptwidget',
        ]);

        if (!$config instanceof WidgetConfig) {
            $config = new WidgetConfig();
            $config->setTenant($tenant);
            $config->setName('Demo Hauptwidget');
            $manager->persist($config);
        }

        $config->setIsActive(true);
        $config->setTitle('Performance Konfigurator');
        $config->setSubtitle('In 60 Sekunden zum passenden Tuning-Paket');
        $config->setButtonText('Jetzt Anfrage senden');
        $config->setSuccessTitle('Anfrage eingegangen');
        $config->setSuccessMessage('Wir melden uns innerhalb von 24 Stunden mit einer passenden Empfehlung.');
        $config->setPrimaryColor('#111931');
        $config->setSecondaryColor('#B4E600');
        $config->setBackgroundColor('#FFFFFF');
        $config->setTextColor('#111111');
        $config->setLayoutVariant('default');
        $config->setTemplateVariant('performance');
        $config->setAllowedDomains(['https://demo.tuningflow.de', 'https://www.demo-tuningflow.de']);
        $config->setCollectPhone(true);
        $config->setCollectEmail(true);
        $config->setCollectVin(true);
        $config->setCollectLicensePlate(true);
        $config->setCollectMileage(true);
        $config->setRequirePhone(true);
        $config->setRequireEmail(false);
        $config->setRequirePrivacyConsent(true);
        $config->setPrivacyText('Ich akzeptiere die Datenschutzhinweise.');
        $config->setPrivacyUrl('https://demo.tuningflow.de/datenschutz');
        $config->setRedirectUrl('https://demo.tuningflow.de/danke');
        $config->setTrackingEnabled(true);

        return $config;
    }

    private function seedWidgetSubmissions(ObjectManager $manager, Tenant $tenant, WidgetConfig $config): void
    {
        $existing = (int) $manager->createQueryBuilder()
            ->select('COUNT(ws.id)')
            ->from(WidgetSubmission::class, 'ws')
            ->where('IDENTITY(ws.tenant) = :tenant')
            ->setParameter('tenant', $tenant->getId()->toBinary(), \Doctrine\DBAL\ParameterType::BINARY)
            ->getQuery()
            ->getSingleScalarResult();

        if ($existing >= 5) {
            return;
        }

        /** @var Lead[] $leads */
        $leads = $manager->getRepository(Lead::class)->findBy(['tenant' => $tenant], ['createdAt' => 'ASC']);

        $rows = [
            [
                'status' => WidgetSubmission::STATUS_LEAD_CREATED,
                'sourceUrl' => 'https://demo.tuningflow.de/chiptuning-audi',
                'referrerUrl' => 'https://www.google.com/search?q=stage+1+audi',
                'ip' => '203.0.113.11',
                'payload' => ['name' => 'Anna Maier', 'phone' => '+49 171 1111111', 'email' => 'anna.maier@example.de'],
                'vehicle' => ['make' => 'Audi', 'model' => 'A3', 'engine' => '2.0 TFSI', 'fuel' => 'benzin'],
                'stage' => ['stage' => 'stage_1', 'service' => 'chiptuning', 'addons' => ['dyno', 'vmax']],
            ],
            [
                'status' => WidgetSubmission::STATUS_LEAD_CREATED,
                'sourceUrl' => 'https://demo.tuningflow.de/dsg-optimierung',
                'referrerUrl' => 'https://www.facebook.com/',
                'ip' => '203.0.113.12',
                'payload' => ['name' => 'Felix Zimmermann', 'phone' => '+49 172 2222222', 'email' => 'felix.z@example.de'],
                'vehicle' => ['make' => 'BMW', 'model' => 'M4', 'engine' => '3.0', 'fuel' => 'benzin'],
                'stage' => ['stage' => 'stage_2', 'service' => 'dsg_optimierung', 'addons' => ['express']],
            ],
            [
                'status' => WidgetSubmission::STATUS_RECEIVED,
                'sourceUrl' => 'https://demo.tuningflow.de/eco-tuning',
                'referrerUrl' => 'https://www.instagram.com/',
                'ip' => '203.0.113.13',
                'payload' => ['name' => 'Jonas Bauer', 'phone' => '+49 173 3333333', 'email' => null],
                'vehicle' => ['make' => 'Seat', 'model' => 'Leon Cupra', 'engine' => '2.0 TSI', 'fuel' => 'benzin'],
                'stage' => ['stage' => 'eco', 'service' => 'eco_tuning', 'addons' => []],
            ],
            [
                'status' => WidgetSubmission::STATUS_FAILED,
                'sourceUrl' => 'https://demo.tuningflow.de/vmax',
                'referrerUrl' => 'https://www.google.com/',
                'ip' => '203.0.113.14',
                'payload' => ['name' => 'Sebastian Koch', 'phone' => '+49 174 4444444', 'email' => 's.koch@example.de'],
                'vehicle' => ['make' => 'Porsche', 'model' => '911', 'engine' => '3.8 Turbo', 'fuel' => 'benzin'],
                'stage' => ['stage' => 'stage_1', 'service' => 'vmax_aufhebung', 'addons' => ['dyno']],
            ],
            [
                'status' => WidgetSubmission::STATUS_LEAD_CREATED,
                'sourceUrl' => 'https://demo.tuningflow.de/stage-1',
                'referrerUrl' => 'https://demo.tuningflow.de/',
                'ip' => '203.0.113.15',
                'payload' => ['name' => 'Marcel Winter', 'phone' => '+49 175 5555555', 'email' => 'm.winter@example.de'],
                'vehicle' => ['make' => 'VW', 'model' => 'Golf GTI', 'engine' => '2.0 TSI', 'fuel' => 'benzin'],
                'stage' => ['stage' => 'stage_1', 'service' => 'chiptuning', 'addons' => ['dsg_optimierung']],
            ],
        ];

        $toCreate = array_slice($rows, $existing);
        foreach ($toCreate as $index => $row) {
            $submission = new WidgetSubmission();
            $submission->setTenant($tenant);
            $submission->setWidgetConfig($config);
            $submission->setLead($row['status'] === WidgetSubmission::STATUS_LEAD_CREATED ? ($leads[$index] ?? null) : null);
            $submission->setStatus($row['status']);
            $submission->setPayload($row['payload']);
            $submission->setVehicleSelection($row['vehicle']);
            $submission->setStageSelection($row['stage']);
            $submission->setSourceUrl($row['sourceUrl']);
            $submission->setReferrerUrl($row['referrerUrl']);
            $submission->setIpAddress($row['ip']);
            $submission->setUserAgent('Mozilla/5.0 (Demo Fixture Bot)');
            $submission->setPrivacyAccepted(true);
            $submission->setPrivacyAcceptedAt(new \DateTimeImmutable('-' . (6 - $index) . ' days'));
            $manager->persist($submission);
        }
    }

    private function ensurePaymentProviderConnections(ObjectManager $manager, Tenant $tenant): void
    {
        $providers = [
            [
                'provider' => PaymentProviderConnection::PROVIDER_MANUAL,
                'isActive' => true,
                'credentials' => null,
                'webhookSecret' => null,
                'bankDetails' => "Empfaenger: TuningFlow Demo Werkstatt GmbH\nIBAN: DE02120300000000202051\nBIC: BYLADEM1001\nVerwendungszweck: Bitte Zahlungslink-ID angeben.",
            ],
            [
                'provider' => PaymentProviderConnection::PROVIDER_STRIPE,
                'isActive' => false,
                'credentials' => ['publishableKey' => 'pk_test_demo', 'secretKeyMasked' => 'sk_test_***'],
                'webhookSecret' => 'whsec_demo_fixture',
                'bankDetails' => null,
            ],
            [
                'provider' => PaymentProviderConnection::PROVIDER_PAYPAL,
                'isActive' => false,
                'credentials' => ['clientId' => 'demo-client-id', 'clientSecretMasked' => '***'],
                'webhookSecret' => null,
                'bankDetails' => null,
            ],
        ];

        foreach ($providers as $row) {
            /** @var PaymentProviderConnection|null $connection */
            $connection = $manager->getRepository(PaymentProviderConnection::class)->findOneBy([
                'tenant' => $tenant,
                'provider' => $row['provider'],
            ]);

            if (!$connection instanceof PaymentProviderConnection) {
                $connection = new PaymentProviderConnection();
                $connection->setTenant($tenant);
                $connection->setProvider($row['provider']);
                $manager->persist($connection);
            }

            $connection->setIsActive($row['isActive']);
            $connection->setCredentialsJson($row['credentials']);
            $connection->setWebhookSecret($row['webhookSecret']);
            $connection->setBankDetails($row['bankDetails']);
        }
    }

    private function seedPaymentsAndTransactions(ObjectManager $manager, Tenant $tenant): void
    {
        /** @var Order|null $order */
        $order = $manager->getRepository(Order::class)->findOneBy([
            'tenant' => $tenant,
            'orderNumber' => 'AU-2026-0001',
        ]);
        /** @var Invoice|null $invoice */
        $invoice = $manager->getRepository(Invoice::class)->findOneBy([
            'tenant' => $tenant,
            'invoiceNumber' => 'RE-2026-0002',
        ]);
        /** @var Quote|null $quote */
        $quote = $manager->getRepository(Quote::class)->findOneBy([
            'tenant' => $tenant,
            'quoteNumber' => 'AN-2026-0002',
        ]);

        $payments = [
            [
                'description' => '[DEMO FIXTURE] Zahlung fuer Rechnung RE-2026-0002',
                'amount' => $invoice?->getGrossAmount() ?? '821.10',
                'method' => Payment::METHOD_BANK_TRANSFER,
                'status' => Payment::STATUS_PENDING,
                'invoice' => $invoice,
                'order' => null,
                'quote' => null,
                'expiresAt' => new \DateTimeImmutable('+10 days'),
                'paidAt' => null,
                'providerTransactionId' => null,
            ],
            [
                'description' => '[DEMO FIXTURE] Anzahlung Auftrag AU-2026-0001',
                'amount' => '249.00',
                'method' => Payment::METHOD_STRIPE,
                'status' => Payment::STATUS_PAID,
                'invoice' => null,
                'order' => $order,
                'quote' => null,
                'expiresAt' => new \DateTimeImmutable('+5 days'),
                'paidAt' => new \DateTimeImmutable('-2 days'),
                'providerTransactionId' => 'pi_demo_0001',
            ],
            [
                'description' => '[DEMO FIXTURE] Angebots-Reservierung AN-2026-0002',
                'amount' => '99.00',
                'method' => Payment::METHOD_PAYPAL,
                'status' => Payment::STATUS_PENDING,
                'invoice' => null,
                'order' => null,
                'quote' => $quote,
                'expiresAt' => new \DateTimeImmutable('+7 days'),
                'paidAt' => null,
                'providerTransactionId' => null,
            ],
            [
                'description' => '[DEMO FIXTURE] Express-Termin manuell bezahlt',
                'amount' => '99.00',
                'method' => Payment::METHOD_MANUAL,
                'status' => Payment::STATUS_PAID,
                'invoice' => null,
                'order' => $order,
                'quote' => null,
                'expiresAt' => new \DateTimeImmutable('+2 days'),
                'paidAt' => new \DateTimeImmutable('-1 day'),
                'providerTransactionId' => 'manual-confirmed-2026-01',
            ],
        ];

        foreach ($payments as $row) {
            /** @var Payment|null $payment */
            $payment = $manager->getRepository(Payment::class)->findOneBy([
                'tenant' => $tenant,
                'description' => $row['description'],
            ]);

            if (!$payment instanceof Payment) {
                $payment = new Payment();
                $payment->setTenant($tenant);
                $manager->persist($payment);
            }

            $payment->setCustomer($row['order']?->getCustomer() ?? $row['invoice']?->getCustomer() ?? $row['quote']?->getCustomer());
            $payment->setInvoice($row['invoice']);
            $payment->setOrder($row['order']);
            $payment->setQuote($row['quote']);
            $payment->setAmount((string) $row['amount']);
            $payment->setCurrency('EUR');
            $payment->setPaymentMethod($row['method']);
            $payment->setStatus($row['status']);
            $payment->setDescription($row['description']);
            $payment->setExpiresAt($row['expiresAt']);
            $payment->setPaidAt($row['paidAt']);
            $payment->setProviderTransactionId($row['providerTransactionId']);
            $payment->setNotes('Automatisch durch Demo-Fixture erzeugt');

            /** @var PaymentTransaction|null $transaction */
            $transaction = $manager->getRepository(PaymentTransaction::class)->findOneBy([
                'payment' => $payment,
                'provider' => $row['method'],
            ]);

            if (!$transaction instanceof PaymentTransaction) {
                $transaction = new PaymentTransaction();
                $transaction->setPayment($payment);
                $transaction->setProvider($row['method']);
                $manager->persist($transaction);
            }

            $transaction->setExternalId($row['providerTransactionId']);
            $transaction->setAmount((string) $row['amount']);
            $transaction->setStatus($row['status'] === Payment::STATUS_PAID ? PaymentTransaction::STATUS_SUCCESS : PaymentTransaction::STATUS_PENDING);
            $transaction->setRawResponse([
                'seed' => true,
                'source' => 'demo_widget_payments',
                'payment_status' => $row['status'],
                'method' => $row['method'],
            ]);
        }
    }
}

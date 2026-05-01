<?php

namespace App\Command;

use App\Entity\Billing\InvoiceExternalReference;
use App\Entity\Billing\InvoiceIntegration;
use App\Entity\Billing\InvoiceSyncLog;
use App\Entity\CRM\Customer;
use App\Entity\Core\Tenant;
use App\Enum\InvoiceProvider;
use App\Enum\InvoiceSyncStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'tuningflow:billing:reset-lexoffice-tenant',
    description: 'Setzt alle Lexoffice-Verknüpfungen und Sync-Daten für einen Tenant zurück.',
)]
class ResetLexofficeTenantDataCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('tenant', InputArgument::REQUIRED, 'Tenant UUID oder Name/CompanyName')
            ->addOption('clear-credentials', null, InputOption::VALUE_NONE, 'Auch API-Key/Credentials in der Integration löschen.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $needle = trim((string)$input->getArgument('tenant'));
        $clearCredentials = (bool)$input->getOption('clear-credentials');

        $tenant = $this->resolveTenant($needle);
        if (!$tenant instanceof Tenant) {
            $io->error('Tenant nicht gefunden: ' . $needle);
            return Command::FAILURE;
        }

        $tenantId = $tenant->getId()->toRfc4122();

        $customerRepo = $this->em->getRepository(Customer::class);
        $customers = $customerRepo->findBy(['tenant' => $tenant]);
        $customersUpdated = 0;
        foreach ($customers as $customer) {
            if (!$customer instanceof Customer) {
                continue;
            }

            $tags = $customer->getTags();
            if (is_array($tags) && isset($tags['_integration']) && is_array($tags['_integration'])) {
                unset($tags['_integration']['lexoffice']);
                if ($tags['_integration'] === []) {
                    unset($tags['_integration']);
                }
                $customer->setTags($tags ?: null);
            }

            if ($customer->getLexofficeCustomerNumber() !== null) {
                $customer->setLexofficeCustomerNumber(null);
            }

            $customersUpdated++;
        }

        $invoiceRefsDeleted = $this->em->createQueryBuilder()
            ->delete(InvoiceExternalReference::class, 'r')
            ->where('r.provider = :provider')
            ->andWhere('r.invoice IN (
                SELECT i1.id FROM App\\Entity\\Billing\\Invoice i1 WHERE i1.tenant = :tenant
            )')
            ->setParameter('provider', InvoiceProvider::Lexoffice)
            ->setParameter('tenant', $tenant)
            ->getQuery()
            ->execute();

        $syncLogsDeleted = $this->em->createQueryBuilder()
            ->delete(InvoiceSyncLog::class, 'l')
            ->where('l.tenant = :tenant')
            ->andWhere('l.provider = :provider')
            ->setParameter('tenant', $tenant)
            ->setParameter('provider', InvoiceProvider::Lexoffice)
            ->getQuery()
            ->execute();

        $invoices = $this->em->createQueryBuilder()
            ->select('i')
            ->from('App\\Entity\\Billing\\Invoice', 'i')
            ->where('i.tenant = :tenant')
            ->setParameter('tenant', $tenant)
            ->getQuery()
            ->getResult();

        $invoicesReset = 0;
        foreach ($invoices as $invoice) {
            if (!method_exists($invoice, 'setSyncStatus') || !method_exists($invoice, 'setProvider')) {
                continue;
            }
            $invoice->setSyncStatus(InvoiceSyncStatus::NotSynced);
            $invoice->setProvider(InvoiceProvider::Internal);
            $invoicesReset++;
        }

        $integration = $this->em->getRepository(InvoiceIntegration::class)->findOneBy([
            'tenant' => $tenant,
            'provider' => InvoiceProvider::Lexoffice,
        ]);

        if ($integration instanceof InvoiceIntegration) {
            $integration->setLastSuccessAt(null);
            $integration->setLastErrorAt(null);
            $integration->setLastErrorMessage(null);
            $integration->setStatus('inactive');
            if ($clearCredentials) {
                $integration->setEncryptedCredentials(null);
            }
        }

        $this->em->flush();

        $io->success('Lexoffice-Daten wurden zurückgesetzt.');
        $io->listing([
            'Tenant: ' . $tenant->getName() . ' (' . $tenantId . ')',
            'Kunden aktualisiert: ' . $customersUpdated,
            'InvoiceExternalReferences gelöscht: ' . (int)$invoiceRefsDeleted,
            'InvoiceSyncLogs gelöscht: ' . (int)$syncLogsDeleted,
            'Rechnungen zurückgesetzt: ' . $invoicesReset,
            'Integration deaktiviert: ' . ($integration instanceof InvoiceIntegration ? 'ja' : 'nein'),
            'Credentials gelöscht: ' . ($clearCredentials ? 'ja' : 'nein'),
        ]);

        return Command::SUCCESS;
    }

    private function resolveTenant(string $needle): ?Tenant
    {
        $repo = $this->em->getRepository(Tenant::class);

        if ($needle !== '' && preg_match('/^[0-9a-fA-F-]{36}$/', $needle) === 1) {
            $tenant = $repo->findOneBy(['id' => $needle]);
            if ($tenant instanceof Tenant) {
                return $tenant;
            }
        }

        $qb = $this->em->createQueryBuilder()
            ->select('t')
            ->from(Tenant::class, 't')
            ->where('LOWER(t.name) = :n OR LOWER(t.companyName) = :n OR LOWER(t.slug) = :n')
            ->setParameter('n', mb_strtolower($needle))
            ->setMaxResults(1);

        $tenant = $qb->getQuery()->getOneOrNullResult();
        return $tenant instanceof Tenant ? $tenant : null;
    }
}

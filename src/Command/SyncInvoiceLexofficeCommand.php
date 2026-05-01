<?php

namespace App\Command;

use App\Entity\Billing\Invoice;
use App\Service\Billing\LexofficeInvoiceSyncService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Uid\Uuid;

#[AsCommand(
    name: 'tuningflow:billing:sync-lexoffice',
    description: 'Synchronisiert eine Rechnung mit Lexoffice und schreibt Sync-Logs.',
)]
class SyncInvoiceLexofficeCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LexofficeInvoiceSyncService $syncService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('invoiceId', InputArgument::REQUIRED, 'UUID der Rechnung');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $invoiceId = (string) $input->getArgument('invoiceId');

        if (!Uuid::isValid($invoiceId)) {
            $output->writeln('<error>Ungültige Invoice-UUID.</error>');
            return Command::INVALID;
        }

        $invoice = $this->em->getRepository(Invoice::class)->find(Uuid::fromString($invoiceId));
        if (!$invoice instanceof Invoice) {
            $output->writeln('<error>Rechnung nicht gefunden.</error>');
            return Command::FAILURE;
        }

        $result = $this->syncService->syncInvoice($invoice);
        if (($result['ok'] ?? false) !== true) {
            $output->writeln('<error>Sync fehlgeschlagen: ' . ($result['message'] ?? 'Unbekannter Fehler') . '</error>');
            return Command::FAILURE;
        }

        $output->writeln('<info>' . $result['message'] . '</info>');
        $output->writeln('Contact-ID: ' . ($result['externalContactId'] ?? '-'));
        $output->writeln('Invoice-ID: ' . ($result['externalInvoiceId'] ?? '-'));

        return Command::SUCCESS;
    }
}


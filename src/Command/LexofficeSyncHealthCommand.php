<?php

namespace App\Command;

use App\Entity\Billing\InvoiceSyncLog;
use App\Enum\InvoiceProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'tuningflow:billing:health-lexoffice-sync',
    description: 'Zeigt die letzten fehlgeschlagenen Lexoffice-Syncs (Health-Check).',
)]
class LexofficeSyncHealthCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('limit', InputArgument::OPTIONAL, 'Anzahl Einträge', '20');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = max(1, (int) $input->getArgument('limit'));

        $rows = $this->em->getRepository(InvoiceSyncLog::class)
            ->createQueryBuilder('l')
            ->leftJoin('l.invoice', 'i')
            ->addSelect('i')
            ->andWhere('l.provider = :provider')
            ->andWhere('l.status = :status')
            ->setParameter('provider', InvoiceProvider::Lexoffice)
            ->setParameter('status', 'failed')
            ->orderBy('l.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        $output->writeln(sprintf('Letzte fehlgeschlagene Lexoffice-Syncs (max. %d)', $limit));

        if ($rows === []) {
            $output->writeln('<info>Keine fehlgeschlagenen Lexoffice-Syncs gefunden.</info>');
            return Command::SUCCESS;
        }

        $table = new Table($output);
        $table->setHeaders(['Zeit', 'Rechnung', 'Action', 'Fehler']);

        foreach ($rows as $log) {
            if (!$log instanceof InvoiceSyncLog) {
                continue;
            }

            $invoiceLabel = '-';
            $invoice = $log->getInvoice();
            if ($invoice !== null) {
                $invoiceLabel = $invoice->getInvoiceNumber() ?: $invoice->getId()->toRfc4122();
            }

            $table->addRow([
                $log->getCreatedAt()->format('Y-m-d H:i:s'),
                $invoiceLabel,
                $log->getAction(),
                $this->truncate((string) ($log->getErrorMessage() ?? '-')),
            ]);
        }

        $table->render();

        return Command::SUCCESS;
    }

    private function truncate(string $value, int $max = 120): string
    {
        return mb_strlen($value) > $max ? mb_substr($value, 0, $max - 3) . '...' : $value;
    }
}

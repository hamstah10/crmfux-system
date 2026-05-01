<?php

namespace App\Command;

use App\Entity\Billing\Invoice;
use App\Entity\Billing\InvoiceExternalReference;
use App\Entity\Billing\InvoiceIntegration;
use App\Enum\InvoiceProvider;
use App\Enum\InvoiceStatus;
use App\Enum\InvoiceSyncStatus;
use App\Enum\PaymentStatus;
use App\Service\Billing\InvoiceService;
use App\Service\Billing\LexofficeApiClient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Uid\Uuid;

#[AsCommand(
    name: 'tuningflow:billing:poll-lexoffice-status',
    description: 'Pollt Lexoffice Rechnungsstatus und synchronisiert lokale Stati.',
)]
class PollLexofficeInvoiceStatusCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LexofficeApiClient $apiClient,
        private readonly InvoiceService $invoiceService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('invoiceId', InputArgument::OPTIONAL, 'Optional: UUID einer einzelnen Rechnung');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $invoiceId = $input->getArgument('invoiceId');

        if (is_string($invoiceId) && $invoiceId !== '') {
            if (!Uuid::isValid($invoiceId)) {
                $output->writeln('<error>Ungültige Invoice-UUID.</error>');
                return Command::INVALID;
            }

            $invoice = $this->em->getRepository(Invoice::class)->find(Uuid::fromString($invoiceId));
            if (!$invoice instanceof Invoice) {
                $output->writeln('<error>Rechnung nicht gefunden.</error>');
                return Command::FAILURE;
            }

            $references = $this->em->getRepository(InvoiceExternalReference::class)->findBy([
                'invoice' => $invoice,
                'provider' => InvoiceProvider::Lexoffice,
            ]);
        } else {
            $references = $this->em->getRepository(InvoiceExternalReference::class)->findBy([
                'provider' => InvoiceProvider::Lexoffice,
            ]);
        }

        $total = count($references);
        $success = 0;
        $failed = 0;

        foreach ($references as $reference) {
            if (!$reference instanceof InvoiceExternalReference) {
                continue;
            }

            $invoice = $reference->getInvoice();
            if (!$invoice instanceof Invoice) {
                continue;
            }

            $externalInvoiceId = trim((string) $reference->getExternalInvoiceId());
            if ($externalInvoiceId === '') {
                $failed++;
                $this->invoiceService->logSync($invoice, 'lexoffice.poll_status', 'failed', null, null, 'Keine externe Invoice-ID hinterlegt.');
                continue;
            }

            $integration = $this->em->getRepository(InvoiceIntegration::class)->findOneBy([
                'tenant' => $invoice->getTenant(),
                'provider' => InvoiceProvider::Lexoffice,
            ]);

            if (!$integration instanceof InvoiceIntegration || !$integration->isActive()) {
                $failed++;
                $this->invoiceService->logSync($invoice, 'lexoffice.poll_status', 'failed', null, null, 'Keine aktive Lexoffice-Integration gefunden.');
                continue;
            }

            $credentials = json_decode((string) $integration->getEncryptedCredentials(), true);
            $apiKey = is_array($credentials) ? trim((string) ($credentials['apiKey'] ?? '')) : '';
            if ($apiKey === '') {
                $failed++;
                $this->invoiceService->logSync($invoice, 'lexoffice.poll_status', 'failed', null, null, 'Kein API-Key in InvoiceIntegration hinterlegt.');
                continue;
            }

            $result = $this->apiClient->request('GET', '/v1/invoices/' . rawurlencode($externalInvoiceId), $apiKey);
            if (($result['ok'] ?? false) !== true) {
                $failed++;
                $invoice->setSyncStatus(InvoiceSyncStatus::Failed);
                $reference->setSyncStatus(InvoiceSyncStatus::Failed);
                $this->invoiceService->logSync($invoice, 'lexoffice.poll_status', 'failed', ['externalInvoiceId' => $externalInvoiceId], $result, 'Polling fehlgeschlagen.');
                $this->em->flush();
                continue;
            }

            $remoteStatus = strtolower((string) ($result['data']['voucherStatus'] ?? $result['data']['status'] ?? ''));
            $remotePayment = strtolower((string) ($result['data']['paymentStatus'] ?? ''));

            if (in_array($remoteStatus, ['paid', 'closed'], true) || in_array($remotePayment, ['paid', 'done'], true)) {
                $invoice->setStatus(InvoiceStatus::Paid);
                $invoice->setPaymentStatus(PaymentStatus::Paid);
                if ($invoice->getPaidAt() === null) {
                    $invoice->setPaidAt(new \DateTimeImmutable());
                }
            } elseif (in_array($remoteStatus, ['overdue'], true)) {
                $invoice->setStatus(InvoiceStatus::Overdue);
            } elseif (in_array($remoteStatus, ['sent', 'open'], true) && $invoice->getStatus() === InvoiceStatus::Created) {
                $invoice->setStatus(InvoiceStatus::Sent);
            }

            $invoice->setSyncStatus(InvoiceSyncStatus::Synced);
            $reference->setSyncStatus(InvoiceSyncStatus::Synced);
            $reference->setLastSyncedAt(new \DateTimeImmutable());

            $this->invoiceService->logSync(
                $invoice,
                'lexoffice.poll_status',
                'success',
                ['externalInvoiceId' => $externalInvoiceId],
                $result,
                null,
            );

            $this->em->flush();
            $success++;
        }

        $output->writeln(sprintf('Polling abgeschlossen. Total: %d | Erfolg: %d | Fehler: %d', $total, $success, $failed));
        return Command::SUCCESS;
    }
}

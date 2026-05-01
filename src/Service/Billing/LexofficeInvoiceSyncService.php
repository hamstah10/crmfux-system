<?php

namespace App\Service\Billing;

use App\Entity\Billing\Invoice;
use App\Entity\Billing\InvoiceExternalReference;
use App\Entity\Billing\InvoiceIntegration;
use App\Enum\InvoiceProvider;
use App\Enum\InvoiceSyncStatus;
use Doctrine\ORM\EntityManagerInterface;

class LexofficeInvoiceSyncService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly InvoiceService $invoiceService,
        private readonly LexofficeApiClient $apiClient,
    ) {}

    /**
     * @return array{ok: bool, message: string, externalInvoiceId?: string, externalContactId?: string}
     */
    public function syncInvoice(Invoice $invoice): array
    {
        $invoice->setProvider(InvoiceProvider::Lexoffice);
        $invoice->setSyncStatus(InvoiceSyncStatus::Pending);
        $this->em->flush();

        $integration = $this->em->getRepository(InvoiceIntegration::class)->findOneBy([
            'tenant' => $invoice->getTenant(),
            'provider' => InvoiceProvider::Lexoffice,
        ]);

        if (!$integration instanceof InvoiceIntegration || !$integration->isActive()) {
            return $this->fail($invoice, $integration, 'Keine aktive Lexoffice-Integration für den Mandanten gefunden.');
        }

        $credentials = $this->decodeCredentials($integration->getEncryptedCredentials());
        $apiKey = trim((string) ($credentials['apiKey'] ?? ''));

        if ($apiKey === '') {
            return $this->fail($invoice, $integration, 'Lexoffice API-Key fehlt in InvoiceIntegration.encryptedCredentials.');
        }

        $contactPayload = $this->buildContactPayload($invoice);
        $contactResult = $this->apiClient->request('POST', '/v1/contacts', $apiKey, $contactPayload);

        if (($contactResult['ok'] ?? false) !== true) {
            return $this->fail(
                $invoice,
                $integration,
                'Kontakt konnte in Lexoffice nicht erstellt/gefunden werden.',
                $contactPayload,
                $contactResult,
            );
        }

        $externalContactId = (string) ($contactResult['data']['id'] ?? $contactResult['data']['contactId'] ?? '');
        if ($externalContactId === '') {
            return $this->fail(
                $invoice,
                $integration,
                'Lexoffice Kontaktantwort enthält keine Contact-ID.',
                $contactPayload,
                $contactResult,
            );
        }

        $invoicePayload = $this->buildInvoicePayload($invoice, $externalContactId);
        $invoiceResult = $this->apiClient->request('POST', '/v1/invoices', $apiKey, $invoicePayload);

        if (($invoiceResult['ok'] ?? false) !== true) {
            return $this->fail(
                $invoice,
                $integration,
                'Rechnung konnte nicht zu Lexoffice übertragen werden.',
                $invoicePayload,
                $invoiceResult,
            );
        }

        $externalInvoiceId = (string) ($invoiceResult['data']['id'] ?? $invoiceResult['data']['invoiceId'] ?? '');
        if ($externalInvoiceId === '') {
            return $this->fail(
                $invoice,
                $integration,
                'Lexoffice Rechnungsantwort enthält keine Invoice-ID.',
                $invoicePayload,
                $invoiceResult,
            );
        }

        $reference = $this->em->getRepository(InvoiceExternalReference::class)->findOneBy([
            'invoice' => $invoice,
            'provider' => InvoiceProvider::Lexoffice,
        ]);

        if (!$reference instanceof InvoiceExternalReference) {
            $reference = new InvoiceExternalReference();
            $reference->setInvoice($invoice);
            $reference->setProvider(InvoiceProvider::Lexoffice);
            $this->em->persist($reference);
        }

        $reference->setExternalContactId($externalContactId);
        $reference->setExternalInvoiceId($externalInvoiceId);
        $reference->setSyncStatus(InvoiceSyncStatus::Synced);
        $reference->setLastSyncedAt(new \DateTimeImmutable());

        $invoice->setSyncStatus(InvoiceSyncStatus::Synced);
        $integration->setLastSuccessAt(new \DateTimeImmutable());
        $integration->setLastErrorAt(null);
        $integration->setLastErrorMessage(null);

        $this->invoiceService->logSync(
            $invoice,
            'lexoffice.sync_invoice',
            'success',
            ['contact' => $contactPayload, 'invoice' => $invoicePayload],
            ['contact' => $contactResult, 'invoice' => $invoiceResult],
            null,
        );

        $this->em->flush();

        return [
            'ok' => true,
            'message' => 'Rechnung erfolgreich mit Lexoffice synchronisiert.',
            'externalInvoiceId' => $externalInvoiceId,
            'externalContactId' => $externalContactId,
        ];
    }

    /** @return array<string, mixed> */
    private function decodeCredentials(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @return array<string, mixed> */
    private function buildContactPayload(Invoice $invoice): array
    {
        $customerName = trim((string) ($invoice->getCustomerNameSnapshot() ?? 'Unbekannter Kunde'));
        $nameParts = preg_split('/\s+/', $customerName) ?: [];
        $firstName = (string) ($nameParts[0] ?? 'Kunde');
        $lastName = (string) ($nameParts[count($nameParts) - 1] ?? '');

        return [
            'version' => 0,
            'roles' => ['customer'],
            'person' => [
                'firstName' => $firstName,
                'lastName' => $lastName,
            ],
            'emailAddresses' => [
                'business' => array_values(array_filter([(string) $invoice->getCustomerEmailSnapshot()])),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function buildInvoicePayload(Invoice $invoice, string $externalContactId): array
    {
        $lineItems = [];
        foreach ($invoice->getItems() as $item) {
            $lineItems[] = [
                'type' => 'custom',
                'name' => (string) $item->getTitle(),
                'quantity' => (float) $item->getQuantity(),
                'unitName' => 'Stk',
                'unitPrice' => [
                    'currency' => $invoice->getCurrency(),
                    'netAmount' => (float) $item->getUnitPriceNet(),
                    'taxRatePercentage' => (float) $item->getTaxRate(),
                ],
            ];
        }

        return [
            'voucherDate' => $invoice->getInvoiceDate()->format('Y-m-d'),
            'address' => ['contactId' => $externalContactId],
            'lineItems' => $lineItems,
            'totalPrice' => [
                'currency' => $invoice->getCurrency(),
                'totalNetAmount' => (float) $invoice->getNetAmount(),
                'totalGrossAmount' => (float) $invoice->getGrossAmount(),
                'totalTaxAmount' => (float) $invoice->getTaxAmount(),
            ],
            'remark' => 'Sync via TuningFlow Invoice #' . ($invoice->getInvoiceNumber() ?? (string) $invoice->getId()),
        ];
    }

    /**
     * @param array<string, mixed>|null $request
     * @param array<string, mixed>|null $response
     * @return array{ok: false, message: string}
     */
    private function fail(Invoice $invoice, ?InvoiceIntegration $integration, string $error, ?array $request = null, ?array $response = null): array
    {
        $invoice->setSyncStatus(InvoiceSyncStatus::Failed);
        if ($integration instanceof InvoiceIntegration) {
            $integration->setLastErrorAt(new \DateTimeImmutable());
            $integration->setLastErrorMessage($error);
        }

        $this->invoiceService->logSync($invoice, 'lexoffice.sync_invoice', 'failed', $request, $response, $error);
        $this->em->flush();

        return ['ok' => false, 'message' => $error];
    }
}


<?php

namespace App\Service\Billing;

use App\Entity\Billing\Invoice;
use App\Entity\Billing\Payment;
use App\Entity\Billing\PaymentProviderConnection;
use App\Entity\Billing\PaymentTransaction;
use App\Entity\Core\Tenant;
use App\Entity\CRM\Customer;
use App\Entity\CRM\Order;
use App\Entity\CRM\Quote;
use App\Enum\PaymentStatus;
use Doctrine\ORM\EntityManagerInterface;

class PaymentService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    /**
     * Creates a payment link for an Invoice.
     */
    public function createForInvoice(Invoice $invoice, string $method = Payment::METHOD_MANUAL, int $validDays = 30): Payment
    {
        $description = 'Rechnung ' . ($invoice->getInvoiceNumber() ?? $invoice->getId());
        $firstItem = $invoice->getItems()->first();
        if ($firstItem !== false && method_exists($firstItem, 'getCatalogItem') && $firstItem->getCatalogItem() !== null) {
            $description = 'Zahlung fuer ' . ($firstItem->getCatalogItem()->getName() ?? $description);
        }

        $payment = $this->buildPayment($invoice->getTenant(), $method)
            ->setInvoice($invoice)
            ->setCustomer($invoice->getCustomer())
            ->setAmount($invoice->getGrossAmount())
            ->setCurrency($invoice->getCurrency())
            ->setDescription($description)
            ->setExpiresAt((new \DateTimeImmutable())->modify("+{$validDays} days"));

        $this->em->persist($payment);
        $this->em->flush();

        return $payment;
    }

    /**
     * Creates a payment link for an Order (deposit or full).
     */
    public function createForOrder(Order $order, string $amount, string $method = Payment::METHOD_MANUAL, int $validDays = 30): Payment
    {
        $payment = $this->buildPayment($order->getTenant(), $method)
            ->setOrder($order)
            ->setCustomer($order->getCustomer())
            ->setAmount($amount)
            ->setDescription('Auftrag ' . ($order->getOrderNumber() ?? $order->getId()))
            ->setExpiresAt((new \DateTimeImmutable())->modify("+{$validDays} days"));

        $this->em->persist($payment);
        $this->em->flush();

        return $payment;
    }

    /**
     * Creates a payment link for a Quote (deposit).
     */
    public function createForQuote(Quote $quote, string $amount, string $method = Payment::METHOD_MANUAL, int $validDays = 14): Payment
    {
        $description = 'Angebot ' . ($quote->getQuoteNumber() ?? $quote->getId());
        $firstItem = $quote->getItems()->first();
        if ($firstItem !== false && method_exists($firstItem, 'getCatalogItem') && $firstItem->getCatalogItem() !== null) {
            $description = 'Anzahlung fuer ' . ($firstItem->getCatalogItem()->getName() ?? $description);
        }

        $payment = $this->buildPayment($quote->getTenant(), $method)
            ->setQuote($quote)
            ->setCustomer($quote->getCustomer())
            ->setAmount($amount)
            ->setDescription($description)
            ->setExpiresAt((new \DateTimeImmutable())->modify("+{$validDays} days"));

        $this->em->persist($payment);
        $this->em->flush();

        return $payment;
    }

    /**
     * Marks a payment as paid (manual confirmation).
     */
    public function markPaid(Payment $payment, ?string $notes = null): void
    {
        $payment->setStatus(Payment::STATUS_PAID)
                ->setPaidAt(new \DateTimeImmutable());

        if ($notes) {
            $payment->setNotes($notes);
        }

        $tx = (new PaymentTransaction())
            ->setPayment($payment)
            ->setProvider($payment->getPaymentMethod())
            ->setStatus(PaymentTransaction::STATUS_SUCCESS)
            ->setAmount($payment->getAmount());
        $this->em->persist($tx);

        // Sync status back to linked entities
        $this->syncPaidStatusToEntity($payment);

        $this->em->flush();
    }

    /**
     * Marks a payment as cancelled.
     */
    public function cancel(Payment $payment): void
    {
        $payment->setStatus(Payment::STATUS_CANCELLED);
        $this->em->flush();
    }

    /**
     * Returns the active provider connection for a tenant and method.
     */
    public function getProviderConnection(Tenant $tenant, string $provider): ?PaymentProviderConnection
    {
        return $this->em->getRepository(PaymentProviderConnection::class)->findOneBy([
            'tenant'   => $tenant,
            'provider' => $provider,
            'isActive' => true,
        ]);
    }

    /**
     * Returns or creates a PaymentProviderConnection for the given tenant + provider.
     */
    public function getOrCreateProviderConnection(Tenant $tenant, string $provider): PaymentProviderConnection
    {
        $conn = $this->em->getRepository(PaymentProviderConnection::class)->findOneBy([
            'tenant'   => $tenant,
            'provider' => $provider,
        ]);

        if (!$conn) {
            $conn = (new PaymentProviderConnection())
                ->setTenant($tenant)
                ->setProvider($provider);
            $this->em->persist($conn);
            $this->em->flush();
        }

        return $conn;
    }

    // -------------------------------------------------------------------------

    private function buildPayment(Tenant $tenant, string $method): Payment
    {
        return (new Payment())
            ->setTenant($tenant)
            ->setPaymentMethod($method)
            ->setStatus(Payment::STATUS_PENDING);
    }

    private function syncPaidStatusToEntity(Payment $payment): void
    {
        if ($payment->getInvoice()) {
            $invoice = $payment->getInvoice();
            $invoice->setPaymentStatus(PaymentStatus::Paid);
            $invoice->setPaidAt(new \DateTimeImmutable());
        }

        if ($payment->getOrder()) {
            $order = $payment->getOrder();
            $order->setPaymentStatus(PaymentStatus::Paid);
        }
    }
}

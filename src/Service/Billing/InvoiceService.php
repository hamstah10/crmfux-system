<?php

namespace App\Service\Billing;

use App\Entity\Billing\Invoice;
use App\Entity\Billing\InvoiceItem;
use App\Entity\Billing\InvoiceSyncLog;
use App\Entity\CRM\Order;
use App\Entity\CRM\Quote;
use App\Entity\Core\User;
use App\Enum\InvoiceStatus;
use App\Enum\PaymentStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class InvoiceService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly InvoiceNumberService $numberService,
    ) {}

    public function createFromOrder(Order $order, UserInterface|null $createdBy): Invoice
    {
        $invoice = new Invoice();
        $invoice->setTenant($order->getTenant());
        $invoice->setCustomer($order->getCustomer());
        $invoice->setVehicle($order->getVehicle());
        $invoice->setOrder($order);
        if ($createdBy instanceof User) {
            $invoice->setCreatedBy($createdBy);
        }

        // Snapshot customer data
        if ($customer = $order->getCustomer()) {
            $invoice->setCustomerNameSnapshot($customer->getFullName());
            $invoice->setCustomerEmailSnapshot($customer->getEmail());

            $addressParts = array_filter([
                $customer->getCompanyName(),
                $customer->getFullName(),
                $customer->getStreet(),
                trim(($customer->getPostalCode() ?? '') . ' ' . ($customer->getCity() ?? '')),
                $customer->getCountry(),
            ]);
            $invoice->setCustomerAddressSnapshot(implode("\n", $addressParts));
        }

        // Snapshot vehicle data
        if ($vehicle = $order->getVehicle()) {
            $invoice->setVehicleSnapshot([
                'brand'        => $vehicle->getBrand(),
                'model'        => $vehicle->getModel(),
                'engine'       => $vehicle->getEngine(),
                'year'         => $vehicle->getYear(),
                'licensePlate' => $vehicle->getLicensePlate(),
                'vin'          => $vehicle->getVin(),
                'stockHp'      => $vehicle->getStockHp(),
                'stockNm'      => $vehicle->getStockNm(),
                'tunedHp'      => $vehicle->getTunedHp(),
                'tunedNm'      => $vehicle->getTunedNm(),
                'stage'        => $vehicle->getStage(),
            ]);
        }

        $this->snapshotTenantData($invoice);

        // Copy items from order quote if available
        if ($quote = $order->getQuote()) {
            $invoice->setQuote($quote);
            $this->copyItemsFromQuote($invoice, $quote);
        } else {
            // Create a placeholder item from order total
            if ($order->getTotalNet()) {
                $item = new InvoiceItem();
                $item->setTitle('Dienstleistung gemäß Auftrag ' . $order->getOrderNumber());
                $item->setQuantity('1.00');
                $item->setUnitPriceNet($order->getTotalNet());
                $item->setTaxRate('19.00');
                $item->calculateTotals();
                $invoice->addItem($item);
                $this->em->persist($item);
            }
        }

        $invoice->recalculateTotals();
        $invoice->setDueDate(new \DateTimeImmutable('+' . $order->getTenant()->getDefaultPaymentDueDays() . ' days'));

        $this->em->persist($invoice);
        $this->em->flush();

        return $invoice;
    }

    public function createFromQuote(Quote $quote, UserInterface|null $createdBy): Invoice
    {
        $invoice = new Invoice();
        $invoice->setTenant($quote->getTenant());
        $invoice->setCustomer($quote->getCustomer());
        $invoice->setVehicle($quote->getVehicle());
        $invoice->setQuote($quote);
        if ($createdBy instanceof User) {
            $invoice->setCreatedBy($createdBy);
        }

        if ($customer = $quote->getCustomer()) {
            $invoice->setCustomerNameSnapshot($customer->getFullName());
            $invoice->setCustomerEmailSnapshot($customer->getEmail());

            $addressParts = array_filter([
                $customer->getCompanyName(),
                $customer->getFullName(),
                $customer->getStreet(),
                trim(($customer->getPostalCode() ?? '') . ' ' . ($customer->getCity() ?? '')),
                $customer->getCountry(),
            ]);
            $invoice->setCustomerAddressSnapshot(implode("\n", $addressParts));
        }

        if ($vehicle = $quote->getVehicle()) {
            $invoice->setVehicleSnapshot([
                'brand'        => $vehicle->getBrand(),
                'model'        => $vehicle->getModel(),
                'engine'       => $vehicle->getEngine(),
                'year'         => $vehicle->getYear(),
                'licensePlate' => $vehicle->getLicensePlate(),
                'vin'          => $vehicle->getVin(),
                'stockHp'      => $vehicle->getStockHp(),
                'stockNm'      => $vehicle->getStockNm(),
                'tunedHp'      => $vehicle->getTunedHp(),
                'tunedNm'      => $vehicle->getTunedNm(),
                'stage'        => $vehicle->getStage(),
            ]);
        }

        $this->snapshotTenantData($invoice);

        $this->copyItemsFromQuote($invoice, $quote);
        $invoice->recalculateTotals();
        $invoice->setDueDate(new \DateTimeImmutable('+' . $quote->getTenant()->getDefaultPaymentDueDays() . ' days'));

        $this->em->persist($invoice);
        $this->em->flush();

        return $invoice;
    }

    public function finalise(Invoice $invoice): void
    {
        if ($invoice->getInvoiceNumber() === null) {
            $invoice->setInvoiceNumber(
                $this->numberService->generateNextNumber($invoice->getTenant())
            );
        }

        $this->snapshotTenantData($invoice);
        $invoice->setStatus(InvoiceStatus::Created);
        $this->em->flush();
    }

    public function markSent(Invoice $invoice): void
    {
        $invoice->setStatus(InvoiceStatus::Sent);
        $invoice->setSentAt(new \DateTimeImmutable());
        $this->em->flush();
    }

    public function markPaid(Invoice $invoice): void
    {
        $invoice->setStatus(InvoiceStatus::Paid);
        $invoice->setPaymentStatus(PaymentStatus::Paid);
        $invoice->setPaidAt(new \DateTimeImmutable());
        $this->em->flush();
    }

    public function cancel(Invoice $invoice): void
    {
        $invoice->setStatus(InvoiceStatus::Cancelled);
        $invoice->setPaymentStatus(PaymentStatus::Cancelled);
        $invoice->setCancelledAt(new \DateTimeImmutable());
        $this->em->flush();
    }

    public function logSync(Invoice $invoice, string $action, string $status, ?array $request = null, ?array $response = null, ?string $error = null): void
    {
        $log = new InvoiceSyncLog();
        $log->setTenant($invoice->getTenant());
        $log->setInvoice($invoice);
        $log->setProvider($invoice->getProvider());
        $log->setAction($action);
        $log->setStatus($status);
        $log->setRequestPayload($request);
        $log->setResponsePayload($response);
        $log->setErrorMessage($error);

        $this->em->persist($log);
        $this->em->flush();
    }

    private function copyItemsFromQuote(Invoice $invoice, Quote $quote): void
    {
        foreach ($quote->getItems() as $qi) {
            $item = new InvoiceItem();
            $item->setTitle($qi->getDescription());
            $item->setQuantity($qi->getQuantity());
            $item->setUnitPriceNet($qi->getUnitPrice());
            $item->setTaxRate($qi->getTaxRate());
            $item->setSortOrder($qi->getPosition());
            $item->calculateTotals();
            $invoice->addItem($item);
            $this->em->persist($item);
        }
    }

    private function snapshotTenantData(Invoice $invoice): void
    {
        $tenant = $invoice->getTenant();
        if ($tenant === null) {
            return;
        }

        $invoice->setTenantCompanySnapshot([
            'name' => $tenant->getName(),
            'companyName' => $tenant->getCompanyName(),
            'legalName' => $tenant->getLegalName(),
            'tradeName' => $tenant->getTradeName(),
            'email' => $tenant->getEmail(),
            'phone' => $tenant->getPhone(),
            'website' => $tenant->getWebsite(),
        ]);

        $invoice->setTenantAddressSnapshot([
            'street' => $tenant->getStreet(),
            'houseNumber' => $tenant->getHouseNumber(),
            'addressLine2' => $tenant->getAddressLine2(),
            'postalCode' => $tenant->getPostalCode(),
            'city' => $tenant->getCity(),
            'state' => $tenant->getState(),
            'country' => $tenant->getCountry(),
        ]);

        $invoice->setTenantTaxSnapshot([
            'taxNumber' => $tenant->getTaxNumber(),
            'vatId' => $tenant->getVatId(),
            'commercialRegister' => $tenant->getCommercialRegister(),
            'commercialRegisterNumber' => $tenant->getCommercialRegisterNumber(),
        ]);

        $invoice->setTenantBankSnapshot([
            'accountHolder' => $tenant->getAccountHolder(),
            'bankName' => $tenant->getBankName(),
            'iban' => $tenant->getIban(),
            'bic' => $tenant->getBic(),
        ]);

        if ($invoice->getTermsText() === null) {
            $invoice->setTermsText($tenant->getInvoicePaymentTerms());
        }
        if ($invoice->getFooterText() === null) {
            $invoice->setFooterText($tenant->getInvoiceFooterText());
        }
    }
}

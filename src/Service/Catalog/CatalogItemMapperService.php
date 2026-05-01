<?php

namespace App\Service\Catalog;

use App\Entity\Billing\Invoice;
use App\Entity\Billing\InvoiceItem;
use App\Entity\Catalog\CatalogItem;
use App\Entity\CRM\Order;
use App\Entity\CRM\Quote;
use App\Entity\CRM\QuoteItem;

class CatalogItemMapperService
{
    public function createQuoteItemFromCatalogItem(Quote $quote, CatalogItem $item, int|float $quantity = 1): QuoteItem
    {
        $qi = new QuoteItem();
        $qi->setQuote($quote);
        $qi->setCatalogItem($item);
        $qi->setSku($item->getSku());
        $qi->setTitle($item->getName());
        $qi->setDescription($item->getShortDescription() ?? '');
        $qi->setQuantity(number_format((float) $quantity, 2, '.', ''));
        $qi->setUnitPrice($item->getActivePriceNet());
        $qi->setTaxRate($item->getTaxRate());

        if ($item->getPurchasePriceNet() !== null) {
            $qi->setPurchasePriceNet($item->getPurchasePriceNet());
            $marginNet = round((float) $item->getActivePriceNet() - (float) $item->getPurchasePriceNet(), 2);
            $qi->setMarginNet(number_format($marginNet, 2, '.', ''));
            $activePrice = (float) $item->getActivePriceNet();
            if ($activePrice > 0) {
                $qi->setMarginPercent(number_format($marginNet / $activePrice * 100, 2, '.', ''));
            }
        }

        $qi->calculateTotals();

        return $qi;
    }

    public function createInvoiceItemFromCatalogItem(Invoice $invoice, CatalogItem $item, int|float $quantity = 1): InvoiceItem
    {
        $ii = new InvoiceItem();
        $ii->setInvoice($invoice);
        $ii->setCatalogItem($item);
        $ii->setSku($item->getSku());
        $ii->setTitle($item->getName());
        $ii->setDescription($item->getShortDescription());
        $ii->setQuantity(number_format((float) $quantity, 2, '.', ''));
        $ii->setUnitPriceNet($item->getActivePriceNet());
        $ii->setTaxRate($item->getTaxRate());

        if ($item->getPurchasePriceNet() !== null) {
            $ii->setPurchasePriceNet($item->getPurchasePriceNet());
        }

        $ii->calculateTotals();

        return $ii;
    }

    public function createOrderPositionFromCatalogItem(Order $order, CatalogItem $item, int|float $quantity = 1): void
    {
        // Current MVP has no dedicated order items entity.
        // We keep order totals in sync based on the referenced quote workflow.
        $net = round((float) $item->getActivePriceNet() * (float) $quantity, 2);
        $tax = round($net * ((float) $item->getTaxRate() / 100), 2);

        $order->setSubtotalNet(number_format($net, 2, '.', ''));
        $order->setTaxAmount(number_format($tax, 2, '.', ''));
        $order->setTotalNet(number_format($net, 2, '.', ''));
        $order->setTotalGross(number_format($net + $tax, 2, '.', ''));
    }
}

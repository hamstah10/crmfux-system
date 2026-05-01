<?php

namespace App\Service\Billing;

use App\Entity\Billing\Invoice;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

class InvoicePdfService
{
    public function __construct(private readonly Environment $twig) {}

    public function renderHtml(Invoice $invoice): string
    {
        return $this->twig->render('pdf/invoice.html.twig', ['invoice' => $invoice]);
    }

    public function generatePdf(Invoice $invoice): string
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->renderHtml($invoice));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    public function pdfResponse(Invoice $invoice): Response
    {
        $filename = 'Rechnung-' . ($invoice->getInvoiceNumber() ?? $invoice->getId()) . '.pdf';

        return new Response(
            $this->generatePdf($invoice),
            Response::HTTP_OK,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]
        );
    }
}

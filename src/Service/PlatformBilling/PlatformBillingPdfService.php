<?php

namespace App\Service\PlatformBilling;

use App\Entity\PlatformBilling\PlatformBillingSettings;
use App\Entity\PlatformBilling\PlatformInvoice;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

class PlatformBillingPdfService
{
    public function __construct(
        private readonly Environment $twig,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function renderInvoiceHtml(PlatformInvoice $invoice): string
    {
        $settings = $this->em->getRepository(PlatformBillingSettings::class)->findOneBy([]);

        return $this->twig->render('pdf/platform_invoice.html.twig', [
            'invoice' => $invoice,
            'settings' => $settings,
        ]);
    }

    public function generatePdf(PlatformInvoice $invoice): string
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->renderInvoiceHtml($invoice));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    public function storePdf(PlatformInvoice $invoice): string
    {
        $pdf = $this->generatePdf($invoice);

        $targetDir = 'public/uploads/platform-invoices';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $basename = ($invoice->getInvoiceNumber() ?? ('platform-' . $invoice->getId())) . '.pdf';
        $absolutePath = $targetDir . '/' . $basename;
        file_put_contents($absolutePath, $pdf);

        $publicPath = '/uploads/platform-invoices/' . $basename;
        $invoice->setPdfPath($publicPath);
        $this->em->flush();

        return $publicPath;
    }

    public function pdfResponse(PlatformInvoice $invoice): Response
    {
        $filename = 'SaaS-Rechnung-' . ($invoice->getInvoiceNumber() ?? $invoice->getId()) . '.pdf';

        return new Response(
            $this->generatePdf($invoice),
            Response::HTTP_OK,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]
        );
    }
}

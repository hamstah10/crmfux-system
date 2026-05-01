<?php

namespace App\Service\PlatformBilling;

use App\Entity\PlatformBilling\PlatformBillingSettings;
use App\Entity\PlatformBilling\PlatformInvoice;
use Doctrine\ORM\EntityManagerInterface;

class PlatformInvoiceNumberService
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function generateNextNumber(): string
    {
        $year = (int) date('Y');

        $prefix = 'TF';
        $settings = $this->em->getRepository(PlatformBillingSettings::class)->findOneBy([]);
        if ($settings && $settings->getInvoicePrefix() !== '') {
            $prefix = strtoupper($settings->getInvoicePrefix());
        }

        $pattern = sprintf('%s-%d-%%', $prefix, $year);
        $numbers = $this->em->getRepository(PlatformInvoice::class)
            ->createQueryBuilder('i')
            ->select('i.invoiceNumber')
            ->where('i.invoiceNumber LIKE :pattern')
            ->setParameter('pattern', $pattern)
            ->getQuery()
            ->getSingleColumnResult();

        $max = 0;
        foreach ($numbers as $number) {
            if (!is_string($number)) {
                continue;
            }
            if (preg_match('/^(?:[A-Z]+)-\\d{4}-(\\d+)$/', $number, $m) === 1) {
                $max = max($max, (int) $m[1]);
            }
        }

        return $this->formatNumber($max + 1, $year, $prefix);
    }

    public function formatNumber(int $number, int $year, string $prefix = 'TF'): string
    {
        return sprintf('%s-%d-%04d', strtoupper($prefix), $year, $number);
    }
}

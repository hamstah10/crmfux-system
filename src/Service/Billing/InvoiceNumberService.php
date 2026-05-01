<?php

namespace App\Service\Billing;

use App\Entity\Billing\InvoiceNumberRange;
use App\Entity\Core\Tenant;
use Doctrine\ORM\EntityManagerInterface;

class InvoiceNumberService
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function generateNextNumber(Tenant $tenant): string
    {
        $year  = (int) date('Y');
        $range = $this->em->getRepository(InvoiceNumberRange::class)->findOneBy([
            'tenant' => $tenant,
            'year'   => $year,
            'isActive' => true,
        ]);

        if ($range === null) {
            $range = new InvoiceNumberRange();
            $range->setTenant($tenant)->setYear($year);
            $this->em->persist($range);
        }

        $number = $range->getNextNumber();
        $range->setNextNumber($number + 1);
        $this->em->flush();

        return $range->formatNumber($number);
    }
}

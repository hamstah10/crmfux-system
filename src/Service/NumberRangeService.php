<?php

namespace App\Service;

use App\Entity\Core\NumberRange;
use App\Entity\Core\Tenant;
use Doctrine\ORM\EntityManagerInterface;

class NumberRangeService
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function next(Tenant $tenant, string $prefix): string
    {
        $year  = (int) date('Y');
        $range = $this->em->getRepository(NumberRange::class)->findOneBy([
            'tenant' => $tenant,
            'prefix' => $prefix,
            'year'   => $year,
        ]);

        if ($range === null) {
            $range = new NumberRange();
            $range->setTenant($tenant)->setPrefix($prefix)->setYear($year);
            $this->em->persist($range);
        }

        $n = $range->getNextNumber();
        $range->setNextNumber($n + 1);
        $this->em->flush();

        return $range->formatNumber($n);
    }
}

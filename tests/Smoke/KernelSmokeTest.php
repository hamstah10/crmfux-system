<?php

namespace App\Tests\Smoke;

use App\Command\SyncInvoiceLexofficeCommand;
use App\Service\Billing\InvoiceService;
use App\Service\Billing\LexofficeInvoiceSyncService;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[CoversNothing]
class KernelSmokeTest extends KernelTestCase
{
    public function testKernelBootsAndCoreServicesAreWired(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $this->assertInstanceOf(InvoiceService::class, $container->get(InvoiceService::class));
        $this->assertInstanceOf(LexofficeInvoiceSyncService::class, $container->get(LexofficeInvoiceSyncService::class));
        $this->assertInstanceOf(SyncInvoiceLexofficeCommand::class, $container->get(SyncInvoiceLexofficeCommand::class));
    }
}


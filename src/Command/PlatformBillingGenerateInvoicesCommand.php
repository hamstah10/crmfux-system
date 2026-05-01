<?php

namespace App\Command;

use App\Entity\Core\TenantSubscription;
use App\Service\PlatformBilling\PlatformInvoiceService;
use App\Service\PlatformBilling\PlatformSubscriptionService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'tuningflow:platform-billing:generate-invoices', description: 'Erzeugt SaaS-Rechnungen fuer faellige Subscriptions')]
class PlatformBillingGenerateInvoicesCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PlatformInvoiceService $invoiceService,
        private readonly PlatformSubscriptionService $subscriptionService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $today = new \DateTimeImmutable('today');

        $subscriptions = $this->em->getRepository(TenantSubscription::class)
            ->createQueryBuilder('s')
            ->where('s.status = :active')
            ->andWhere('s.nextBillingAt IS NOT NULL')
            ->andWhere('s.nextBillingAt <= :today')
            ->setParameter('active', 'active')
            ->setParameter('today', $today)
            ->getQuery()
            ->getResult();

        if ($subscriptions === []) {
            $io->success('Keine faelligen Subscriptions gefunden.');
            return Command::SUCCESS;
        }

        $created = 0;
        foreach ($subscriptions as $subscription) {
            $invoice = $this->invoiceService->createInvoiceForSubscription($subscription);
            $this->subscriptionService->advanceBillingPeriod($subscription);
            $created++;

            $io->writeln(sprintf(
                'Rechnung %s fuer Tenant %s erzeugt.',
                $invoice->getInvoiceNumber(),
                $subscription->getTenant()?->getSlug() ?? 'n/a'
            ));
        }

        $this->em->flush();

        $io->success(sprintf('%d SaaS-Rechnungen erzeugt.', $created));
        return Command::SUCCESS;
    }
}

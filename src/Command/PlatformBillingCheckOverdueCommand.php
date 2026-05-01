<?php

namespace App\Command;

use App\Entity\PlatformBilling\PlatformInvoice;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'tuningflow:platform-billing:check-overdue', description: 'Markiert ueberfaellige SaaS-Rechnungen')]
class PlatformBillingCheckOverdueCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $today = new \DateTimeImmutable('today');

        $invoices = $this->em->getRepository(PlatformInvoice::class)
            ->createQueryBuilder('i')
            ->where('i.paymentStatus = :open')
            ->andWhere('i.dueDate IS NOT NULL')
            ->andWhere('i.dueDate < :today')
            ->andWhere('i.status NOT IN (:excluded)')
            ->setParameter('open', 'open')
            ->setParameter('today', $today)
            ->setParameter('excluded', ['paid', 'cancelled'])
            ->getQuery()
            ->getResult();

        if ($invoices === []) {
            $io->success('Keine ueberfaelligen SaaS-Rechnungen gefunden.');
            return Command::SUCCESS;
        }

        foreach ($invoices as $invoice) {
            $invoice->setStatus('overdue');

            if ($invoice->getSubscription()) {
                $invoice->getSubscription()->setStatus('past_due');
                $invoice->getSubscription()->setPaymentStatus('past_due');
            }
        }

        $this->em->flush();

        $io->success(sprintf('%d Rechnungen auf overdue gesetzt.', count($invoices)));
        return Command::SUCCESS;
    }
}

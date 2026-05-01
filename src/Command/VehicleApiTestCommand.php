<?php

namespace App\Command;

use App\Entity\Core\Tenant;
use App\Service\VehicleData\VehicleApiClient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'tuningflow:vehicle-api:test', description: 'Tests vehicle API connection for a tenant.')]
class VehicleApiTestCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly VehicleApiClient $client,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('tenantSlug', InputArgument::REQUIRED, 'Tenant slug');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $tenantSlug = (string)$input->getArgument('tenantSlug');

        $tenant = $this->em->getRepository(Tenant::class)->findOneBy(['slug' => $tenantSlug]);
        if (!$tenant instanceof Tenant) {
            $io->error('Tenant nicht gefunden: ' . $tenantSlug);
            return Command::FAILURE;
        }

        if ($this->client->testConnection($tenant)) {
            $io->success('Vehicle API Verbindung erfolgreich.');
            return Command::SUCCESS;
        }

        $io->error('Vehicle API Verbindung fehlgeschlagen.');
        return Command::FAILURE;
    }
}

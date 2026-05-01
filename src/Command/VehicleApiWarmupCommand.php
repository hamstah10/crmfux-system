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

#[AsCommand(name: 'tuningflow:vehicle-api:warmup', description: 'Warms up vehicle API cache for basic lists.')]
class VehicleApiWarmupCommand extends Command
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

        try {
            $types = $this->client->getTypes($tenant);
            $io->success('Warmup abgeschlossen. Typen geladen: ' . count($types['data'] ?? $types));
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $io->error('Warmup fehlgeschlagen: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}

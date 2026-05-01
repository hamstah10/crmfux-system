<?php

namespace App\Command;

use App\Entity\Core\Tenant;
use App\Service\VehicleData\VehicleApiCacheService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'tuningflow:vehicle-api:cache-clear', description: 'Clears vehicle API cache (global or by tenant slug).')]
class VehicleApiCacheClearCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly VehicleApiCacheService $cacheService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('tenantSlug', InputArgument::OPTIONAL, 'Tenant slug');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $tenantSlug = $input->getArgument('tenantSlug');

        $tenant = null;
        if (is_string($tenantSlug) && $tenantSlug !== '') {
            $tenant = $this->em->getRepository(Tenant::class)->findOneBy(['slug' => $tenantSlug]);
            if (!$tenant instanceof Tenant) {
                $io->error('Tenant nicht gefunden: ' . $tenantSlug);
                return Command::FAILURE;
            }
        }

        $count = $this->cacheService->clear($tenant);
        $io->success('Cache-Einträge gelöscht: ' . $count);

        return Command::SUCCESS;
    }
}

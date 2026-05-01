<?php

namespace App\Command;

use App\Entity\Billing\InvoiceIntegration;
use App\Entity\Core\Module;
use App\Entity\Core\TenantModule;
use App\Enum\InvoiceProvider;
use App\Enum\TenantModuleSource;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'tuningflow:billing:sync-lexoffice-tenant-modules',
    description: 'Erstellt/aktualisiert TenantModule fuer aktive Lexoffice-Integrationen.',
)]
class SyncLexofficeTenantModulesCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $lexofficeModule = $this->em->getRepository(Module::class)->findOneBy(['key' => 'lexoffice_integration']);
        if (!$lexofficeModule instanceof Module) {
            $io->error('Modul "lexoffice_integration" wurde nicht gefunden.');
            return Command::FAILURE;
        }

        $integrations = $this->em->getRepository(InvoiceIntegration::class)->findBy([
            'provider' => InvoiceProvider::Lexoffice,
            'status' => 'active',
        ]);

        $created = 0;
        $updated = 0;

        foreach ($integrations as $integration) {
            $tenant = $integration->getTenant();
            if ($tenant === null) {
                continue;
            }

            $tenantModule = $this->em->getRepository(TenantModule::class)->findOneBy([
                'tenant' => $tenant,
                'module' => $lexofficeModule,
            ]);

            if (!$tenantModule instanceof TenantModule) {
                $tenantModule = (new TenantModule())
                    ->setTenant($tenant)
                    ->setModule($lexofficeModule);
                $this->em->persist($tenantModule);
                $created++;
            } else {
                $updated++;
            }

            $tenantModule
                ->setIsEnabled(true)
                ->setSource(TenantModuleSource::Addon)
                ->setIsPaidAddon(true)
                ->setIsIncludedInPlan(false)
                ->setMonthlyPriceNet($lexofficeModule->getMonthlyPriceNet())
                ->setYearlyPriceNet($lexofficeModule->getYearlyPriceNet())
                ->setSetupFeeNet($lexofficeModule->getSetupFeeNet())
                ->setCurrency($lexofficeModule->getCurrency());
        }

        $this->em->flush();

        $io->success(sprintf(
            'Lexoffice Tenant-Module synchronisiert. Erstellt: %d, Aktualisiert: %d',
            $created,
            $updated
        ));

        return Command::SUCCESS;
    }
}

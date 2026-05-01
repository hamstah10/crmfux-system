<?php

namespace App\Command;

use App\Service\Communication\AutomationExecutorService;
use App\Service\Communication\AutomationSchedulerService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'tuningflow:automation:run',
    description: 'Führt alle fälligen Automations-Jobs aus'
)]
class AutomationRunCommand extends Command
{
    public function __construct(
        private readonly AutomationSchedulerService $scheduler,
        private readonly AutomationExecutorService  $executor,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('TuningFlow — Automation Runner');

        $processed = $this->scheduler->runDueJobs($this->executor);

        if ($processed === 0) {
            $io->success('Keine fälligen Jobs vorhanden.');
        } else {
            $io->success(sprintf('%d Job(s) ausgeführt.', $processed));
        }

        return Command::SUCCESS;
    }
}

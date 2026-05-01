<?php

namespace App\Command;

use App\Service\Communication\FollowUpAutomationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'tuningflow:followups:check',
    description: 'Sendet Erinnerungs-E-Mails für heute fällige Follow-ups'
)]
class FollowUpsCheckCommand extends Command
{
    public function __construct(
        private readonly FollowUpAutomationService $followUpService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('TuningFlow — Follow-up Reminder');

        $sent = $this->followUpService->sendDueTodayReminders();

        if ($sent === 0) {
            $io->success('Keine fälligen Follow-up-Erinnerungen heute.');
        } else {
            $io->success(sprintf('%d Erinnerung(en) gesendet.', $sent));
        }

        return Command::SUCCESS;
    }
}

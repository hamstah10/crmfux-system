<?php

namespace App\Service\Communication;

use App\Entity\Communication\AutomationJob;
use App\Entity\Communication\AutomationRule;
use App\Entity\Core\Tenant;
use App\Repository\Communication\AutomationRuleRepository;
use App\Repository\Communication\AutomationJobRepository;
use Doctrine\ORM\EntityManagerInterface;

class AutomationSchedulerService
{
    public function __construct(
        private readonly AutomationRuleRepository $ruleRepository,
        private readonly AutomationJobRepository  $jobRepository,
        private readonly EntityManagerInterface   $em,
    ) {}

    /**
     * Creates an AutomationJob for every active rule whose triggerKey matches.
     * Called when a CRM event fires (e.g. lead created, quote sent).
     */
    public function scheduleForTrigger(
        Tenant $tenant,
        string $triggerKey,
        string $entityType,
        int    $entityId,
        array  $payload = [],
    ): int {
        $rules = $this->ruleRepository->findActiveTriggerRules($tenant, $triggerKey);
        $count = 0;

        foreach ($rules as $rule) {
            // Avoid duplicate jobs for same rule + entity
            $existing = $this->jobRepository->findPendingForRuleAndEntity($rule, $entityType, $entityId);
            if ($existing) {
                continue;
            }

            $delay = $rule->getDelayMinutes() ?? 0;
            $scheduledAt = (new \DateTimeImmutable())->modify("+{$delay} minutes");

            $job = (new AutomationJob())
                ->setTenant($tenant)
                ->setRule($rule)
                ->setEntityType($entityType)
                ->setEntityId($entityId)
                ->setScheduledAt($scheduledAt)
                ->setStatus(AutomationJob::STATUS_PENDING)
                ->setPayloadJson($payload ?: null);

            $this->em->persist($job);
            $count++;
        }

        if ($count > 0) {
            $this->em->flush();
        }

        return $count;
    }

    /**
     * Cancels all pending jobs for a given entity (e.g. when entity is deleted).
     */
    public function cancelJobsForEntity(string $entityType, int $entityId): int
    {
        $jobs = $this->jobRepository->findPendingForEntity($entityType, $entityId);
        $count = 0;

        foreach ($jobs as $job) {
            $job->setStatus(AutomationJob::STATUS_CANCELLED);
            $count++;
        }

        if ($count > 0) {
            $this->em->flush();
        }

        return $count;
    }

    /**
     * Fetches and executes all due pending jobs.
     * Returns the number of jobs processed.
     */
    public function runDueJobs(AutomationExecutorService $executor): int
    {
        $jobs  = $this->jobRepository->findDueJobs();
        $count = 0;

        foreach ($jobs as $job) {
            $job->setStatus(AutomationJob::STATUS_PROCESSING);
            $this->em->flush();

            try {
                $executor->execute($job);
                $job->setStatus(AutomationJob::STATUS_DONE)
                    ->setExecutedAt(new \DateTimeImmutable());
            } catch (\Throwable $e) {
                $job->setStatus(AutomationJob::STATUS_FAILED)
                    ->setExecutedAt(new \DateTimeImmutable())
                    ->setErrorMessage(substr($e->getMessage(), 0, 1000));
            }

            $this->em->flush();
            $count++;
        }

        return $count;
    }
}

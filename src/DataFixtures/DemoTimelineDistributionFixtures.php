<?php

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\Persistence\ObjectManager;

class DemoTimelineDistributionFixtures extends Fixture implements FixtureGroupInterface
{
    public static function getGroups(): array
    {
        return ['demo_timeline'];
    }

    public function load(ObjectManager $manager): void
    {
        if (!method_exists($manager, 'getConnection')) {
            return;
        }

        /** @var Connection $conn */
        $conn = $manager->getConnection();
        $tenantId = $conn->fetchOne("SELECT id FROM tenants WHERE slug = 'demo' LIMIT 1");
        if (!is_string($tenantId) || $tenantId === '') {
            return;
        }

        $base = new \DateTimeImmutable('-84 days');

        $this->spreadBinaryTable($conn, $tenantId, 'leads', $base, 4);
        $this->spreadBinaryTable($conn, $tenantId, 'quotes', $base->modify('+8 days'), 6);
        $this->spreadBinaryTable($conn, $tenantId, 'orders', $base->modify('+12 days'), 7);
        $this->spreadBinaryTable($conn, $tenantId, 'invoices', $base->modify('+16 days'), 9);
        $this->spreadBinaryTable($conn, $tenantId, 'payments', $base->modify('+18 days'), 10);
        $this->spreadBinaryTable($conn, $tenantId, 'appointments', $base->modify('+10 days'), 5);

        $this->spreadIntegerTable($conn, $tenantId, 'widget_submissions', $base->modify('+6 days'), 5);
        $this->spreadIntegerTable($conn, $tenantId, 'stage_selections', $base->modify('+11 days'), 6);
        $this->spreadIntegerTable($conn, $tenantId, 'communication_logs', $base->modify('+9 days'), 6);
        $this->spreadIntegerTable($conn, $tenantId, 'automation_jobs', $base->modify('+14 days'), 10);
        $this->spreadIntegerTable($conn, $tenantId, 'follow_ups', $base->modify('+7 days'), 5);

        $this->normalizeQuotes($conn, $tenantId);
        $this->normalizeOrders($conn, $tenantId);
        $this->normalizeInvoices($conn, $tenantId);
        $this->normalizePayments($conn, $tenantId);
        $this->normalizeAppointments($conn, $tenantId);
        $this->normalizeWidgetSubmissions($conn, $tenantId);
        $this->normalizeCommunicationLogs($conn, $tenantId);
        $this->normalizeAutomationJobs($conn, $tenantId);
        $this->normalizeFollowUps($conn, $tenantId);
    }

    private function spreadBinaryTable(Connection $conn, string $tenantId, string $table, \DateTimeImmutable $start, int $dayStep): void
    {
        $rows = $conn->fetchAllAssociative(
            "SELECT id FROM {$table} WHERE tenant_id = :tenant ORDER BY created_at ASC, id ASC",
            ['tenant' => $tenantId],
            ['tenant' => ParameterType::BINARY]
        );

        foreach ($rows as $index => $row) {
            $created = $this->buildDate($start, $index, $dayStep);
            $params = ['created' => $created->format('Y-m-d H:i:s'), 'id' => $row['id']];
            $types = ['id' => ParameterType::BINARY];
            $sql = "UPDATE {$table} SET created_at = :created";

            if ($this->hasColumn($conn, $table, 'updated_at')) {
                $sql .= ", updated_at = :updated";
                $params['updated'] = $created->modify('+1 hour')->format('Y-m-d H:i:s');
            }

            $sql .= " WHERE id = :id";
            $conn->executeStatement($sql, $params, $types);
        }
    }

    private function spreadIntegerTable(Connection $conn, string $tenantId, string $table, \DateTimeImmutable $start, int $dayStep): void
    {
        $rows = $conn->fetchAllAssociative(
            "SELECT id FROM {$table} WHERE tenant_id = :tenant ORDER BY created_at ASC, id ASC",
            ['tenant' => $tenantId],
            ['tenant' => ParameterType::BINARY]
        );

        foreach ($rows as $index => $row) {
            $created = $this->buildDate($start, $index, $dayStep);
            $params = ['created' => $created->format('Y-m-d H:i:s'), 'id' => (int) $row['id']];
            $types = ['id' => ParameterType::INTEGER];
            $sql = "UPDATE {$table} SET created_at = :created";

            if ($this->hasColumn($conn, $table, 'updated_at')) {
                $sql .= ", updated_at = :updated";
                $params['updated'] = $created->modify('+1 hour')->format('Y-m-d H:i:s');
            }

            $sql .= " WHERE id = :id";
            $conn->executeStatement($sql, $params, $types);
        }
    }

    private function normalizeQuotes(Connection $conn, string $tenantId): void
    {
        $rows = $conn->fetchAllAssociative(
            "SELECT id, status, created_at FROM quotes WHERE tenant_id = :tenant ORDER BY created_at ASC",
            ['tenant' => $tenantId],
            ['tenant' => ParameterType::BINARY]
        );

        foreach ($rows as $row) {
            $created = new \DateTimeImmutable((string) $row['created_at']);
            $status = (string) $row['status'];
            $sentAt = null;
            $acceptedAt = null;
            $rejectedAt = null;

            if (in_array($status, ['sent', 'accepted', 'rejected', 'expired'], true)) {
                $sentAt = $created->modify('+2 hours')->format('Y-m-d H:i:s');
            }
            if ($status === 'accepted') {
                $acceptedAt = $created->modify('+3 days')->format('Y-m-d H:i:s');
            }
            if ($status === 'rejected') {
                $rejectedAt = $created->modify('+2 days')->format('Y-m-d H:i:s');
            }

            $conn->executeStatement(
                "UPDATE quotes
                 SET valid_until = :validUntil, sent_at = :sentAt, accepted_at = :acceptedAt, rejected_at = :rejectedAt
                 WHERE id = :id",
                [
                    'validUntil' => $created->modify('+14 days')->format('Y-m-d'),
                    'sentAt' => $sentAt,
                    'acceptedAt' => $acceptedAt,
                    'rejectedAt' => $rejectedAt,
                    'id' => $row['id'],
                ],
                ['id' => ParameterType::BINARY]
            );
        }
    }

    private function normalizeOrders(Connection $conn, string $tenantId): void
    {
        $rows = $conn->fetchAllAssociative(
            "SELECT id, status, created_at FROM orders WHERE tenant_id = :tenant ORDER BY created_at ASC",
            ['tenant' => $tenantId],
            ['tenant' => ParameterType::BINARY]
        );

        foreach ($rows as $index => $row) {
            $created = new \DateTimeImmutable((string) $row['created_at']);
            $status = (string) $row['status'];
            $scheduledAt = $created->modify('+' . (2 + ($index % 5)) . ' days');
            $startedAt = null;
            $completedAt = null;
            $cancelledAt = null;

            if ($status === 'in_progress') {
                $startedAt = $scheduledAt->modify('+2 hours')->format('Y-m-d H:i:s');
            } elseif ($status === 'completed') {
                $startedAt = $scheduledAt->modify('+1 hour')->format('Y-m-d H:i:s');
                $completedAt = $scheduledAt->modify('+5 hours')->format('Y-m-d H:i:s');
            } elseif ($status === 'cancelled') {
                $cancelledAt = $scheduledAt->modify('-4 hours')->format('Y-m-d H:i:s');
            }

            $conn->executeStatement(
                "UPDATE orders
                 SET scheduled_at = :scheduledAt, started_at = :startedAt, completed_at = :completedAt, cancelled_at = :cancelledAt
                 WHERE id = :id",
                [
                    'scheduledAt' => $scheduledAt->format('Y-m-d H:i:s'),
                    'startedAt' => $startedAt,
                    'completedAt' => $completedAt,
                    'cancelledAt' => $cancelledAt,
                    'id' => $row['id'],
                ],
                ['id' => ParameterType::BINARY]
            );
        }
    }

    private function normalizeInvoices(Connection $conn, string $tenantId): void
    {
        $rows = $conn->fetchAllAssociative(
            "SELECT id, status, created_at FROM invoices WHERE tenant_id = :tenant ORDER BY created_at ASC",
            ['tenant' => $tenantId],
            ['tenant' => ParameterType::BINARY]
        );

        foreach ($rows as $row) {
            $created = new \DateTimeImmutable((string) $row['created_at']);
            $status = (string) $row['status'];

            $sentAt = in_array($status, ['sent', 'paid', 'overdue'], true)
                ? $created->modify('+1 hour')->format('Y-m-d H:i:s')
                : null;
            $paidAt = $status === 'paid'
                ? $created->modify('+5 days')->format('Y-m-d H:i:s')
                : null;

            $conn->executeStatement(
                "UPDATE invoices
                 SET invoice_date = :invoiceDate, due_date = :dueDate, sent_at = :sentAt, paid_at = :paidAt
                 WHERE id = :id",
                [
                    'invoiceDate' => $created->format('Y-m-d'),
                    'dueDate' => $created->modify('+14 days')->format('Y-m-d'),
                    'sentAt' => $sentAt,
                    'paidAt' => $paidAt,
                    'id' => $row['id'],
                ],
                ['id' => ParameterType::BINARY]
            );
        }
    }

    private function normalizePayments(Connection $conn, string $tenantId): void
    {
        $rows = $conn->fetchAllAssociative(
            "SELECT id, status, created_at FROM payments WHERE tenant_id = :tenant ORDER BY created_at ASC",
            ['tenant' => $tenantId],
            ['tenant' => ParameterType::BINARY]
        );

        foreach ($rows as $row) {
            $created = new \DateTimeImmutable((string) $row['created_at']);
            $status = (string) $row['status'];

            $paidAt = $status === 'paid' ? $created->modify('+2 days')->format('Y-m-d H:i:s') : null;
            $expiresAt = $created->modify('+10 days')->format('Y-m-d H:i:s');

            $conn->executeStatement(
                "UPDATE payments SET expires_at = :expiresAt, paid_at = :paidAt WHERE id = :id",
                ['expiresAt' => $expiresAt, 'paidAt' => $paidAt, 'id' => $row['id']],
                ['id' => ParameterType::BINARY]
            );
        }
    }

    private function normalizeAppointments(Connection $conn, string $tenantId): void
    {
        $rows = $conn->fetchAllAssociative(
            "SELECT id, status, created_at FROM appointments WHERE tenant_id = :tenant ORDER BY created_at ASC",
            ['tenant' => $tenantId],
            ['tenant' => ParameterType::BINARY]
        );

        foreach ($rows as $index => $row) {
            $created = new \DateTimeImmutable((string) $row['created_at']);
            $scheduledAt = $created->modify('+' . (1 + ($index % 12)) . ' days');
            $duration = 60;
            $endsAt = $scheduledAt->modify('+' . $duration . ' minutes')->format('Y-m-d H:i:s');

            $conn->executeStatement(
                "UPDATE appointments
                 SET scheduled_at = :scheduledAt, ends_at = :endsAt, duration_minutes = :duration, reminder_at = :reminderAt
                 WHERE id = :id",
                [
                    'scheduledAt' => $scheduledAt->format('Y-m-d H:i:s'),
                    'endsAt' => $endsAt,
                    'duration' => $duration,
                    'reminderAt' => $scheduledAt->modify('-24 hours')->format('Y-m-d H:i:s'),
                    'id' => $row['id'],
                ],
                ['id' => ParameterType::BINARY, 'duration' => ParameterType::INTEGER]
            );
        }
    }

    private function normalizeWidgetSubmissions(Connection $conn, string $tenantId): void
    {
        $rows = $conn->fetchAllAssociative(
            "SELECT id, created_at FROM widget_submissions WHERE tenant_id = :tenant ORDER BY created_at ASC",
            ['tenant' => $tenantId],
            ['tenant' => ParameterType::BINARY]
        );

        foreach ($rows as $row) {
            $created = new \DateTimeImmutable((string) $row['created_at']);
            $conn->executeStatement(
                "UPDATE widget_submissions SET privacy_accepted_at = :acceptedAt WHERE id = :id",
                [
                    'acceptedAt' => $created->format('Y-m-d H:i:s'),
                    'id' => (int) $row['id'],
                ],
                ['id' => ParameterType::INTEGER]
            );
        }
    }

    private function normalizeCommunicationLogs(Connection $conn, string $tenantId): void
    {
        $rows = $conn->fetchAllAssociative(
            "SELECT id, status, created_at FROM communication_logs WHERE tenant_id = :tenant ORDER BY created_at ASC",
            ['tenant' => $tenantId],
            ['tenant' => ParameterType::BINARY]
        );

        foreach ($rows as $row) {
            $created = new \DateTimeImmutable((string) $row['created_at']);
            $status = (string) $row['status'];
            $sentAt = $status === 'sent' ? $created->modify('+2 minutes')->format('Y-m-d H:i:s') : null;
            $failedAt = $status === 'failed' ? $created->modify('+2 minutes')->format('Y-m-d H:i:s') : null;

            $conn->executeStatement(
                "UPDATE communication_logs SET sent_at = :sentAt, failed_at = :failedAt WHERE id = :id",
                [
                    'sentAt' => $sentAt,
                    'failedAt' => $failedAt,
                    'id' => (int) $row['id'],
                ],
                ['id' => ParameterType::INTEGER]
            );
        }
    }

    private function normalizeAutomationJobs(Connection $conn, string $tenantId): void
    {
        $rows = $conn->fetchAllAssociative(
            "SELECT id, status, created_at FROM automation_jobs WHERE tenant_id = :tenant ORDER BY created_at ASC",
            ['tenant' => $tenantId],
            ['tenant' => ParameterType::BINARY]
        );

        foreach ($rows as $row) {
            $created = new \DateTimeImmutable((string) $row['created_at']);
            $scheduledAt = $created->modify('+45 minutes');
            $status = (string) $row['status'];
            $executedAt = in_array($status, ['done', 'failed'], true)
                ? $scheduledAt->modify('+5 minutes')->format('Y-m-d H:i:s')
                : null;

            $conn->executeStatement(
                "UPDATE automation_jobs SET scheduled_at = :scheduledAt, executed_at = :executedAt WHERE id = :id",
                [
                    'scheduledAt' => $scheduledAt->format('Y-m-d H:i:s'),
                    'executedAt' => $executedAt,
                    'id' => (int) $row['id'],
                ],
                ['id' => ParameterType::INTEGER]
            );
        }
    }

    private function normalizeFollowUps(Connection $conn, string $tenantId): void
    {
        $rows = $conn->fetchAllAssociative(
            "SELECT id, is_done, created_at FROM follow_ups WHERE tenant_id = :tenant ORDER BY created_at ASC",
            ['tenant' => $tenantId],
            ['tenant' => ParameterType::BINARY]
        );

        foreach ($rows as $index => $row) {
            $created = new \DateTimeImmutable((string) $row['created_at']);
            $dueAt = $created->modify('+' . (2 + ($index % 9)) . ' days');
            $isDone = (int) $row['is_done'] === 1;
            $completedAt = $isDone ? $dueAt->modify('-1 hour')->format('Y-m-d H:i:s') : null;

            $conn->executeStatement(
                "UPDATE follow_ups SET due_at = :dueAt, completed_at = :completedAt WHERE id = :id",
                [
                    'dueAt' => $dueAt->format('Y-m-d H:i:s'),
                    'completedAt' => $completedAt,
                    'id' => (int) $row['id'],
                ],
                ['id' => ParameterType::INTEGER]
            );
        }
    }

    private function buildDate(\DateTimeImmutable $start, int $index, int $dayStep): \DateTimeImmutable
    {
        $hour = 8 + ($index % 10);
        $minute = ($index * 13) % 60;
        return $start
            ->modify('+' . ($index * $dayStep) . ' days')
            ->setTime($hour, $minute, 0);
    }

    private function hasColumn(Connection $conn, string $table, string $column): bool
    {
        $value = $conn->fetchOne(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tableName AND COLUMN_NAME = :columnName",
            ['tableName' => $table, 'columnName' => $column]
        );

        return (int) $value > 0;
    }
}

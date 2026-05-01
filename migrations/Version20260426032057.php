<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260426032057 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 9: analytics_snapshots, tracking_events';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE analytics_snapshots (
            id INT AUTO_INCREMENT NOT NULL,
            tenant_id BINARY(16) DEFAULT NULL,
            scope VARCHAR(20) NOT NULL,
            metric_key VARCHAR(100) NOT NULL,
            period_start DATE NOT NULL,
            period_end DATE NOT NULL,
            value_json JSON NOT NULL,
            created_at DATETIME NOT NULL,
            INDEX IDX_23A0EFA79033212A (tenant_id),
            INDEX idx_snapshot_lookup (tenant_id, scope, metric_key, period_start),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("CREATE TABLE tracking_events (
            id INT AUTO_INCREMENT NOT NULL,
            tenant_id BINARY(16) DEFAULT NULL,
            event_name VARCHAR(80) NOT NULL,
            entity_type VARCHAR(100) DEFAULT NULL,
            entity_id VARCHAR(36) DEFAULT NULL,
            source VARCHAR(255) DEFAULT NULL,
            payload_json JSON DEFAULT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            user_agent LONGTEXT DEFAULT NULL,
            created_at DATETIME NOT NULL,
            INDEX IDX_FB0BD4069033212A (tenant_id),
            INDEX idx_tracking_lookup (tenant_id, event_name, created_at),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("ALTER TABLE analytics_snapshots ADD CONSTRAINT FK_23A0EFA79033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE");
        $this->addSql("ALTER TABLE tracking_events ADD CONSTRAINT FK_FB0BD4069033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE SET NULL");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE analytics_snapshots DROP FOREIGN KEY FK_23A0EFA79033212A");
        $this->addSql("ALTER TABLE tracking_events DROP FOREIGN KEY FK_FB0BD4069033212A");
        $this->addSql("DROP TABLE analytics_snapshots");
        $this->addSql("DROP TABLE tracking_events");
    }
}

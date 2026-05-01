<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260428100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add website lead fields to leads table: source_module, payload, UTMs, ip, privacy, make tenant nullable';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<SQL
            ALTER TABLE leads
                ADD source_module VARCHAR(50) DEFAULT NULL,
                ADD source_component VARCHAR(100) DEFAULT NULL,
                ADD payload JSON DEFAULT NULL,
                ADD utm_source VARCHAR(255) DEFAULT NULL,
                ADD utm_medium VARCHAR(255) DEFAULT NULL,
                ADD utm_campaign VARCHAR(255) DEFAULT NULL,
                ADD utm_term VARCHAR(255) DEFAULT NULL,
                ADD utm_content VARCHAR(255) DEFAULT NULL,
                ADD ip_address VARCHAR(50) DEFAULT NULL,
                ADD user_agent LONGTEXT DEFAULT NULL,
                ADD internal_notes LONGTEXT DEFAULT NULL,
                ADD privacy_accepted TINYINT(1) NOT NULL DEFAULT 0,
                ADD privacy_accepted_at DATETIME DEFAULT NULL,
                MODIFY tenant_id BINARY(16) DEFAULT NULL
        SQL);

        $this->addSql('CREATE INDEX leads_source_module_idx ON leads (source_module)');
        $this->addSql('CREATE INDEX leads_ip_address_idx ON leads (ip_address)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX leads_source_module_idx ON leads');
        $this->addSql('DROP INDEX leads_ip_address_idx ON leads');

        $this->addSql(<<<SQL
            ALTER TABLE leads
                DROP source_module,
                DROP source_component,
                DROP payload,
                DROP utm_source,
                DROP utm_medium,
                DROP utm_campaign,
                DROP utm_term,
                DROP utm_content,
                DROP ip_address,
                DROP user_agent,
                DROP internal_notes,
                DROP privacy_accepted,
                DROP privacy_accepted_at,
                MODIFY tenant_id BINARY(16) NOT NULL
        SQL);
    }
}

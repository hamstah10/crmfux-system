<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260426021347 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE automation_jobs (id INT AUTO_INCREMENT NOT NULL, entity_type VARCHAR(150) NOT NULL, entity_id INT NOT NULL, scheduled_at DATETIME NOT NULL, executed_at DATETIME DEFAULT NULL, status VARCHAR(20) NOT NULL, error_message LONGTEXT DEFAULT NULL, payload_json JSON DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, rule_id INT DEFAULT NULL, INDEX IDX_D94B80729033212A (tenant_id), INDEX IDX_D94B8072744E0351 (rule_id), INDEX IDX_D94B80729033212A7B00651C9CC65F6 (tenant_id, status, scheduled_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE automation_rules (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, trigger_key VARCHAR(80) NOT NULL, delay_minutes INT DEFAULT NULL, channel VARCHAR(30) NOT NULL, is_active TINYINT NOT NULL, conditions_json JSON DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, template_id INT DEFAULT NULL, INDEX IDX_DCEE67FE9033212A (tenant_id), INDEX IDX_DCEE67FE5DA0FB8 (template_id), INDEX IDX_DCEE67FE9033212A1B5771DD (tenant_id, is_active), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE email_templates (id INT AUTO_INCREMENT NOT NULL, key_name VARCHAR(80) NOT NULL, name VARCHAR(150) NOT NULL, subject VARCHAR(255) NOT NULL, body LONGTEXT NOT NULL, is_system_template TINYINT NOT NULL, is_active TINYINT NOT NULL, available_variables JSON DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) DEFAULT NULL, INDEX IDX_6023E2A59033212A (tenant_id), INDEX IDX_6023E2A59033212AD824A5CF (tenant_id, key_name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE message_templates (id INT AUTO_INCREMENT NOT NULL, key_name VARCHAR(80) NOT NULL, name VARCHAR(150) NOT NULL, channel VARCHAR(30) NOT NULL, message LONGTEXT NOT NULL, is_system_template TINYINT NOT NULL, is_active TINYINT NOT NULL, available_variables JSON DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) DEFAULT NULL, INDEX IDX_5917BB89033212A (tenant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE automation_jobs ADD CONSTRAINT FK_D94B80729033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE automation_jobs ADD CONSTRAINT FK_D94B8072744E0351 FOREIGN KEY (rule_id) REFERENCES automation_rules (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE automation_rules ADD CONSTRAINT FK_DCEE67FE9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE automation_rules ADD CONSTRAINT FK_DCEE67FE5DA0FB8 FOREIGN KEY (template_id) REFERENCES email_templates (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE email_templates ADD CONSTRAINT FK_6023E2A59033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE message_templates ADD CONSTRAINT FK_5917BB89033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE communication_logs ADD provider VARCHAR(80) DEFAULT NULL, ADD provider_message_id VARCHAR(255) DEFAULT NULL, ADD failed_at DATETIME DEFAULT NULL, ADD failure_reason LONGTEXT DEFAULT NULL, ADD invoice_id BINARY(16) DEFAULT NULL, ADD appointment_id BINARY(16) DEFAULT NULL');
        $this->addSql('ALTER TABLE communication_logs ADD CONSTRAINT FK_CF58BE882989F1FD FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE communication_logs ADD CONSTRAINT FK_CF58BE88E5B533F9 FOREIGN KEY (appointment_id) REFERENCES appointments (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_CF58BE882989F1FD ON communication_logs (invoice_id)');
        $this->addSql('CREATE INDEX IDX_CF58BE88E5B533F9 ON communication_logs (appointment_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE automation_jobs DROP FOREIGN KEY FK_D94B80729033212A');
        $this->addSql('ALTER TABLE automation_jobs DROP FOREIGN KEY FK_D94B8072744E0351');
        $this->addSql('ALTER TABLE automation_rules DROP FOREIGN KEY FK_DCEE67FE9033212A');
        $this->addSql('ALTER TABLE automation_rules DROP FOREIGN KEY FK_DCEE67FE5DA0FB8');
        $this->addSql('ALTER TABLE email_templates DROP FOREIGN KEY FK_6023E2A59033212A');
        $this->addSql('ALTER TABLE message_templates DROP FOREIGN KEY FK_5917BB89033212A');
        $this->addSql('DROP TABLE automation_jobs');
        $this->addSql('DROP TABLE automation_rules');
        $this->addSql('DROP TABLE email_templates');
        $this->addSql('DROP TABLE message_templates');
        $this->addSql('ALTER TABLE communication_logs DROP FOREIGN KEY FK_CF58BE882989F1FD');
        $this->addSql('ALTER TABLE communication_logs DROP FOREIGN KEY FK_CF58BE88E5B533F9');
        $this->addSql('DROP INDEX IDX_CF58BE882989F1FD ON communication_logs');
        $this->addSql('DROP INDEX IDX_CF58BE88E5B533F9 ON communication_logs');
        $this->addSql('ALTER TABLE communication_logs DROP provider, DROP provider_message_id, DROP failed_at, DROP failure_reason, DROP invoice_id, DROP appointment_id');
    }
}

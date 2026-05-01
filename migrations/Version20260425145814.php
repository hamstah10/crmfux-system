<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260425145814 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE communication_logs (id INT AUTO_INCREMENT NOT NULL, channel VARCHAR(30) NOT NULL, direction VARCHAR(20) NOT NULL, subject VARCHAR(255) DEFAULT NULL, body LONGTEXT NOT NULL, created_at DATETIME NOT NULL, tenant_id BINARY(16) NOT NULL, author_id BINARY(16) DEFAULT NULL, customer_id BINARY(16) DEFAULT NULL, lead_id BINARY(16) DEFAULT NULL, INDEX IDX_CF58BE889033212A (tenant_id), INDEX IDX_CF58BE88F675F31B (author_id), INDEX IDX_CF58BE889395C3F3 (customer_id), INDEX IDX_CF58BE8855458D (lead_id), INDEX IDX_CF58BE889033212A8B8E8428 (tenant_id, created_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE communication_logs ADD CONSTRAINT FK_CF58BE889033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE communication_logs ADD CONSTRAINT FK_CF58BE88F675F31B FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE communication_logs ADD CONSTRAINT FK_CF58BE889395C3F3 FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE communication_logs ADD CONSTRAINT FK_CF58BE8855458D FOREIGN KEY (lead_id) REFERENCES leads (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE communication_logs DROP FOREIGN KEY FK_CF58BE889033212A');
        $this->addSql('ALTER TABLE communication_logs DROP FOREIGN KEY FK_CF58BE88F675F31B');
        $this->addSql('ALTER TABLE communication_logs DROP FOREIGN KEY FK_CF58BE889395C3F3');
        $this->addSql('ALTER TABLE communication_logs DROP FOREIGN KEY FK_CF58BE8855458D');
        $this->addSql('DROP TABLE communication_logs');
    }
}

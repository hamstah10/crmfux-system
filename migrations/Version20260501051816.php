<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260501051816 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE tenant_text_templates (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(80) NOT NULL, template_key VARCHAR(120) NOT NULL, locale VARCHAR(10) NOT NULL, title VARCHAR(190) DEFAULT NULL, subject VARCHAR(255) DEFAULT NULL, content LONGTEXT NOT NULL, is_default TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, INDEX IDX_26CD29C89033212A (tenant_id), INDEX IDX_26CD29C89033212A8CDE5729 (tenant_id, type), UNIQUE INDEX UNIQ_26CD29C89033212A8CDE572924FB228B4180C698 (tenant_id, type, template_key, locale), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE tenant_text_templates ADD CONSTRAINT FK_26CD29C89033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE customers ADD preferred_locale VARCHAR(10) DEFAULT NULL');
        $this->addSql('ALTER TABLE invoices ADD invoice_locale VARCHAR(10) NOT NULL');
        $this->addSql('ALTER TABLE quotes ADD quote_locale VARCHAR(10) NOT NULL');
        $this->addSql('ALTER TABLE tenants ADD enabled_locales JSON NOT NULL, ADD fallback_locale VARCHAR(10) NOT NULL, ADD tax_profile VARCHAR(50) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE tenant_text_templates DROP FOREIGN KEY FK_26CD29C89033212A');
        $this->addSql('DROP TABLE tenant_text_templates');
        $this->addSql('ALTER TABLE customers DROP preferred_locale');
        $this->addSql('ALTER TABLE invoices DROP invoice_locale');
        $this->addSql('ALTER TABLE quotes DROP quote_locale');
        $this->addSql('ALTER TABLE tenants DROP enabled_locales, DROP fallback_locale, DROP tax_profile');
    }
}

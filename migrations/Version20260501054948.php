<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260501054948 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE tenant_text_template_translations (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(190) DEFAULT NULL, subject VARCHAR(255) DEFAULT NULL, content LONGTEXT DEFAULT NULL, locale VARCHAR(5) NOT NULL, translatable_id INT DEFAULT NULL, INDEX IDX_38A0490D2C2AC5D3 (translatable_id), UNIQUE INDEX tenant_text_template_translations_unique_translation (translatable_id, locale), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE tenant_text_template_translations ADD CONSTRAINT FK_38A0490D2C2AC5D3 FOREIGN KEY (translatable_id) REFERENCES tenant_text_templates (id) ON DELETE CASCADE');
        $this->addSql('INSERT INTO tenant_text_template_translations (title, subject, content, locale, translatable_id) SELECT title, subject, content, LEFT(locale, 5), id FROM tenant_text_templates');
        $this->addSql('DROP INDEX UNIQ_26CD29C89033212A8CDE572924FB228B4180C698 ON tenant_text_templates');
        $this->addSql('ALTER TABLE tenant_text_templates DROP locale, DROP title, DROP subject, DROP content');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_26CD29C89033212A8CDE572924FB228B ON tenant_text_templates (tenant_id, type, template_key)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE tenant_text_template_translations DROP FOREIGN KEY FK_38A0490D2C2AC5D3');
        $this->addSql('DROP TABLE tenant_text_template_translations');
        $this->addSql('DROP INDEX UNIQ_26CD29C89033212A8CDE572924FB228B ON tenant_text_templates');
        $this->addSql('ALTER TABLE tenant_text_templates ADD locale VARCHAR(10) NOT NULL, ADD title VARCHAR(190) DEFAULT NULL, ADD subject VARCHAR(255) DEFAULT NULL, ADD content LONGTEXT NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_26CD29C89033212A8CDE572924FB228B4180C698 ON tenant_text_templates (tenant_id, type, template_key, locale)');
    }
}

<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260501060148 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE email_templates ADD locale VARCHAR(10) NOT NULL DEFAULT 'de'");
        $this->addSql("UPDATE email_templates SET locale = 'de' WHERE locale = '' OR locale IS NULL");
        $this->addSql("ALTER TABLE email_templates ALTER locale DROP DEFAULT");
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE email_templates DROP locale');
    }
}

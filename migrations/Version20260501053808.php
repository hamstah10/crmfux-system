<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260501053808 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE system_languages (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(10) NOT NULL, name VARCHAR(120) NOT NULL, native_name VARCHAR(120) DEFAULT NULL, is_active TINYINT NOT NULL, is_default TINYINT NOT NULL, sort_order INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_A30E5BC477153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql("INSERT INTO system_languages (code, name, native_name, is_active, is_default, sort_order, created_at) VALUES
            ('de', 'German', 'Deutsch', 1, 1, 10, NOW()),
            ('en', 'English', 'English', 1, 0, 20, NOW()),
            ('nl', 'Dutch', 'Nederlands', 1, 0, 30, NOW()),
            ('fr', 'French', 'Français', 1, 0, 40, NOW()),
            ('it', 'Italian', 'Italiano', 1, 0, 50, NOW()),
            ('es', 'Spanish', 'Español', 1, 0, 60, NOW()),
            ('pl', 'Polish', 'Polski', 1, 0, 70, NOW())
        ");
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE system_languages');
    }
}

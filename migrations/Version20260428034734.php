<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260428034734 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE modules CHANGE is_core is_core TINYINT NOT NULL, CHANGE is_public is_public TINYINT NOT NULL, CHANGE is_bookable is_bookable TINYINT NOT NULL, CHANGE is_addon is_addon TINYINT NOT NULL, CHANGE is_coming_soon is_coming_soon TINYINT NOT NULL, CHANGE is_beta is_beta TINYINT NOT NULL, CHANGE tax_rate tax_rate NUMERIC(5, 2) NOT NULL, CHANGE currency currency VARCHAR(3) NOT NULL, CHANGE trial_available trial_available TINYINT NOT NULL, CHANGE sort_order sort_order INT NOT NULL, CHANGE created_at created_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE subscription_plans CHANGE is_public is_public TINYINT NOT NULL, CHANGE is_popular is_popular TINYINT NOT NULL');
        $this->addSql('ALTER TABLE tenant_modules DROP enabled_at, CHANGE is_included_in_plan is_included_in_plan TINYINT NOT NULL, CHANGE is_paid_addon is_paid_addon TINYINT NOT NULL, CHANGE currency currency VARCHAR(3) NOT NULL, CHANGE created_at created_at DATETIME NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE modules CHANGE is_core is_core TINYINT DEFAULT 0 NOT NULL, CHANGE is_public is_public TINYINT DEFAULT 1 NOT NULL, CHANGE is_bookable is_bookable TINYINT DEFAULT 0 NOT NULL, CHANGE is_addon is_addon TINYINT DEFAULT 0 NOT NULL, CHANGE is_coming_soon is_coming_soon TINYINT DEFAULT 0 NOT NULL, CHANGE is_beta is_beta TINYINT DEFAULT 0 NOT NULL, CHANGE tax_rate tax_rate NUMERIC(5, 2) DEFAULT \'19.00\' NOT NULL, CHANGE currency currency VARCHAR(3) DEFAULT \'EUR\' NOT NULL, CHANGE trial_available trial_available TINYINT DEFAULT 0 NOT NULL, CHANGE sort_order sort_order INT DEFAULT 0 NOT NULL, CHANGE created_at created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL');
        $this->addSql('ALTER TABLE subscription_plans CHANGE is_public is_public TINYINT DEFAULT 1 NOT NULL, CHANGE is_popular is_popular TINYINT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE tenant_modules ADD enabled_at DATETIME NOT NULL, CHANGE is_included_in_plan is_included_in_plan TINYINT DEFAULT 0 NOT NULL, CHANGE is_paid_addon is_paid_addon TINYINT DEFAULT 0 NOT NULL, CHANGE currency currency VARCHAR(3) DEFAULT \'EUR\' NOT NULL, CHANGE created_at created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL');
    }
}

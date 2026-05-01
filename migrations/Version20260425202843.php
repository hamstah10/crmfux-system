<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260425202843 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE subscription_plans CHANGE sort_order sort_order INT NOT NULL, CHANGE tax_rate tax_rate NUMERIC(5, 2) NOT NULL, CHANGE currency currency VARCHAR(3) NOT NULL, CHANGE is_custom is_custom TINYINT NOT NULL, CHANGE created_at created_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE tenant_subscriptions CHANGE billing_interval billing_interval VARCHAR(20) NOT NULL, CHANGE payment_status payment_status VARCHAR(20) NOT NULL, CHANGE tax_rate tax_rate NUMERIC(5, 2) NOT NULL, CHANGE currency currency VARCHAR(3) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE subscription_plans CHANGE sort_order sort_order INT DEFAULT 0 NOT NULL, CHANGE tax_rate tax_rate NUMERIC(5, 2) DEFAULT \'19.00\' NOT NULL, CHANGE currency currency VARCHAR(3) DEFAULT \'EUR\' NOT NULL, CHANGE is_custom is_custom TINYINT DEFAULT 0 NOT NULL, CHANGE created_at created_at DATETIME DEFAULT CURRENT_TIMESTAMP');
        $this->addSql('ALTER TABLE tenant_subscriptions CHANGE billing_interval billing_interval VARCHAR(20) DEFAULT \'monthly\' NOT NULL, CHANGE payment_status payment_status VARCHAR(20) DEFAULT \'open\' NOT NULL, CHANGE tax_rate tax_rate NUMERIC(5, 2) DEFAULT \'19.00\' NOT NULL, CHANGE currency currency VARCHAR(3) DEFAULT \'EUR\' NOT NULL');
    }
}

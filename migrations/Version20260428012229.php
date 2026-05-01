<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260428012229 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE modules ADD short_description VARCHAR(255) DEFAULT NULL, ADD category VARCHAR(50) DEFAULT NULL, ADD icon VARCHAR(50) DEFAULT NULL, ADD color VARCHAR(20) DEFAULT NULL, ADD is_public TINYINT NOT NULL, ADD is_bookable TINYINT NOT NULL, ADD is_addon TINYINT NOT NULL, ADD is_coming_soon TINYINT NOT NULL, ADD is_beta TINYINT NOT NULL, ADD requires_module_keys JSON DEFAULT NULL, ADD conflicts_with_module_keys JSON DEFAULT NULL, ADD default_included_in_plans JSON DEFAULT NULL, ADD monthly_price_net NUMERIC(10, 2) DEFAULT NULL, ADD yearly_price_net NUMERIC(10, 2) DEFAULT NULL, ADD setup_fee_net NUMERIC(10, 2) DEFAULT NULL, ADD tax_rate NUMERIC(5, 2) NOT NULL, ADD currency VARCHAR(3) NOT NULL, ADD trial_available TINYINT NOT NULL, ADD trial_days INT DEFAULT NULL, ADD sort_order INT NOT NULL, ADD created_at DATETIME NOT NULL, ADD updated_at DATETIME DEFAULT NULL, CHANGE is_core_module is_core TINYINT NOT NULL');
        $this->addSql('ALTER TABLE subscription_plans ADD badge VARCHAR(50) DEFAULT NULL, ADD included_module_keys JSON DEFAULT NULL, ADD included_addon_keys JSON DEFAULT NULL, ADD limits_json JSON DEFAULT NULL, ADD is_public TINYINT NOT NULL, ADD is_popular TINYINT NOT NULL');
        $this->addSql('ALTER TABLE tenant_modules ADD source VARCHAR(20) DEFAULT NULL, ADD module_status VARCHAR(20) DEFAULT NULL, ADD is_included_in_plan TINYINT NOT NULL, ADD is_paid_addon TINYINT NOT NULL, ADD monthly_price_net NUMERIC(10, 2) DEFAULT NULL, ADD yearly_price_net NUMERIC(10, 2) DEFAULT NULL, ADD setup_fee_net NUMERIC(10, 2) DEFAULT NULL, ADD currency VARCHAR(3) NOT NULL, ADD limits_json JSON DEFAULT NULL, ADD settings_json JSON DEFAULT NULL, ADD activated_at DATETIME DEFAULT NULL, ADD deactivated_at DATETIME DEFAULT NULL, ADD trial_ends_at DATETIME DEFAULT NULL, ADD cancelled_at DATETIME DEFAULT NULL, ADD updated_at DATETIME DEFAULT NULL, CHANGE enabled_at created_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE tenant_subscriptions ADD base_price_net NUMERIC(10, 2) DEFAULT NULL, ADD addons_price_net NUMERIC(10, 2) DEFAULT NULL, ADD discount_net NUMERIC(10, 2) DEFAULT NULL, ADD tax_amount NUMERIC(10, 2) DEFAULT NULL, ADD total_gross NUMERIC(10, 2) DEFAULT NULL, ADD modules_snapshot JSON DEFAULT NULL, ADD addons_snapshot JSON DEFAULT NULL, ADD limits_snapshot JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE modules ADD is_core_module TINYINT NOT NULL, DROP short_description, DROP category, DROP icon, DROP color, DROP is_core, DROP is_public, DROP is_bookable, DROP is_addon, DROP is_coming_soon, DROP is_beta, DROP requires_module_keys, DROP conflicts_with_module_keys, DROP default_included_in_plans, DROP monthly_price_net, DROP yearly_price_net, DROP setup_fee_net, DROP tax_rate, DROP currency, DROP trial_available, DROP trial_days, DROP sort_order, DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE subscription_plans DROP badge, DROP included_module_keys, DROP included_addon_keys, DROP limits_json, DROP is_public, DROP is_popular');
        $this->addSql('ALTER TABLE tenant_modules DROP source, DROP module_status, DROP is_included_in_plan, DROP is_paid_addon, DROP monthly_price_net, DROP yearly_price_net, DROP setup_fee_net, DROP currency, DROP limits_json, DROP settings_json, DROP activated_at, DROP deactivated_at, DROP trial_ends_at, DROP cancelled_at, DROP updated_at, CHANGE created_at enabled_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE tenant_subscriptions DROP base_price_net, DROP addons_price_net, DROP discount_net, DROP tax_amount, DROP total_gross, DROP modules_snapshot, DROP addons_snapshot, DROP limits_snapshot');
    }
}

<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: adjusted for existing data.
 */
final class Version20260428011843 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add module pricing, platform add-ons, tenant add-ons and subscription pricing fields';
    }

    public function up(Schema $schema): void
    {
        /**
         * New tables
         */
        $this->addSql("
            CREATE TABLE platform_addons (
                id INT AUTO_INCREMENT NOT NULL,
                addon_key VARCHAR(100) NOT NULL,
                name VARCHAR(150) NOT NULL,
                description LONGTEXT DEFAULT NULL,
                category VARCHAR(50) DEFAULT NULL,
                billing_type VARCHAR(30) NOT NULL,
                unit_name VARCHAR(50) DEFAULT NULL,
                monthly_price_net NUMERIC(10, 2) DEFAULT NULL,
                yearly_price_net NUMERIC(10, 2) DEFAULT NULL,
                one_time_price_net NUMERIC(10, 2) DEFAULT NULL,
                setup_fee_net NUMERIC(10, 2) DEFAULT NULL,
                tax_rate NUMERIC(5, 2) NOT NULL DEFAULT 19.00,
                currency VARCHAR(3) NOT NULL DEFAULT 'EUR',
                included_quantity INT NOT NULL DEFAULT 0,
                max_quantity INT DEFAULT NULL,
                is_quantity_based TINYINT NOT NULL DEFAULT 0,
                requires_module_keys JSON DEFAULT NULL,
                is_active TINYINT NOT NULL DEFAULT 1,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT NULL,
                UNIQUE INDEX UNIQ_31823D6ABF565E12 (addon_key),
                PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4
        ");

        $this->addSql("
            CREATE TABLE tenant_addons (
                id INT AUTO_INCREMENT NOT NULL,
                quantity INT NOT NULL DEFAULT 1,
                status VARCHAR(20) NOT NULL DEFAULT 'active',
                unit_price_net NUMERIC(10, 2) DEFAULT NULL,
                total_price_net NUMERIC(10, 2) DEFAULT NULL,
                tax_rate NUMERIC(5, 2) NOT NULL DEFAULT 19.00,
                total_gross NUMERIC(10, 2) DEFAULT NULL,
                currency VARCHAR(3) NOT NULL DEFAULT 'EUR',
                starts_at DATE DEFAULT NULL,
                ends_at DATE DEFAULT NULL,
                cancelled_at DATE DEFAULT NULL,
                settings_json JSON DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT NULL,
                tenant_id BINARY(16) NOT NULL,
                subscription_id INT DEFAULT NULL,
                addon_id INT NOT NULL,
                INDEX IDX_FACE426E9033212A (tenant_id),
                INDEX IDX_FACE426E9A1887DC (subscription_id),
                INDEX IDX_FACE426ECC642678 (addon_id),
                PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4
        ");

        $this->addSql("
            ALTER TABLE tenant_addons 
            ADD CONSTRAINT FK_FACE426E9033212A 
            FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
        ");

        $this->addSql("
            ALTER TABLE tenant_addons 
            ADD CONSTRAINT FK_FACE426E9A1887DC 
            FOREIGN KEY (subscription_id) REFERENCES tenant_subscriptions (id) ON DELETE SET NULL
        ");

        $this->addSql("
            ALTER TABLE tenant_addons 
            ADD CONSTRAINT FK_FACE426ECC642678 
            FOREIGN KEY (addon_id) REFERENCES platform_addons (id)
        ");

        /**
         * Clean broken zero dates before changing enabled_at to created_at.
         */
        $this->addSql("
            UPDATE tenant_modules
            SET enabled_at = NOW()
            WHERE enabled_at = '0000-00-00 00:00:00'
               OR enabled_at IS NULL
        ");

        /**
         * Existing table: modules
         *
         * Important:
         * Existing rows need safe defaults for new NOT NULL columns.
         */
        $this->addSql("
            ALTER TABLE modules
                ADD short_description VARCHAR(255) DEFAULT NULL,
                ADD category VARCHAR(50) DEFAULT NULL,
                ADD icon VARCHAR(50) DEFAULT NULL,
                ADD color VARCHAR(20) DEFAULT NULL,
                ADD is_public TINYINT NOT NULL DEFAULT 1,
                ADD is_bookable TINYINT NOT NULL DEFAULT 0,
                ADD is_addon TINYINT NOT NULL DEFAULT 0,
                ADD is_coming_soon TINYINT NOT NULL DEFAULT 0,
                ADD is_beta TINYINT NOT NULL DEFAULT 0,
                ADD requires_module_keys JSON DEFAULT NULL,
                ADD conflicts_with_module_keys JSON DEFAULT NULL,
                ADD default_included_in_plans JSON DEFAULT NULL,
                ADD monthly_price_net NUMERIC(10, 2) DEFAULT NULL,
                ADD yearly_price_net NUMERIC(10, 2) DEFAULT NULL,
                ADD setup_fee_net NUMERIC(10, 2) DEFAULT NULL,
                ADD tax_rate NUMERIC(5, 2) NOT NULL DEFAULT 19.00,
                ADD currency VARCHAR(3) NOT NULL DEFAULT 'EUR',
                ADD trial_available TINYINT NOT NULL DEFAULT 0,
                ADD trial_days INT DEFAULT NULL,
                ADD sort_order INT NOT NULL DEFAULT 0,
                ADD created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                ADD updated_at DATETIME DEFAULT NULL,
                CHANGE is_core_module is_core TINYINT NOT NULL
        ");

        /**
         * Existing table: subscription_plans
         */
        $this->addSql("
            ALTER TABLE subscription_plans
                ADD badge VARCHAR(50) DEFAULT NULL,
                ADD included_module_keys JSON DEFAULT NULL,
                ADD included_addon_keys JSON DEFAULT NULL,
                ADD limits_json JSON DEFAULT NULL,
                ADD is_public TINYINT NOT NULL DEFAULT 1,
                ADD is_popular TINYINT NOT NULL DEFAULT 0
        ");

        /**
         * Existing table: tenant_modules
         *
         * enabled_at becomes created_at.
         */
        $this->addSql("
            ALTER TABLE tenant_modules
                ADD source VARCHAR(20) DEFAULT NULL,
                ADD module_status VARCHAR(20) DEFAULT NULL,
                ADD is_included_in_plan TINYINT NOT NULL DEFAULT 0,
                ADD is_paid_addon TINYINT NOT NULL DEFAULT 0,
                ADD monthly_price_net NUMERIC(10, 2) DEFAULT NULL,
                ADD yearly_price_net NUMERIC(10, 2) DEFAULT NULL,
                ADD setup_fee_net NUMERIC(10, 2) DEFAULT NULL,
                ADD currency VARCHAR(3) NOT NULL DEFAULT 'EUR',
                ADD limits_json JSON DEFAULT NULL,
                ADD settings_json JSON DEFAULT NULL,
                ADD activated_at DATETIME DEFAULT NULL,
                ADD deactivated_at DATETIME DEFAULT NULL,
                ADD trial_ends_at DATETIME DEFAULT NULL,
                ADD cancelled_at DATETIME DEFAULT NULL,
                ADD updated_at DATETIME DEFAULT NULL,
                CHANGE enabled_at created_at DATETIME NOT NULL
        ");

        /**
         * Fill useful default values after migration.
         */
        $this->addSql("
            UPDATE tenant_modules
            SET 
                source = COALESCE(source, 'manual'),
                module_status = COALESCE(module_status, 'active'),
                activated_at = COALESCE(activated_at, created_at),
                currency = COALESCE(currency, 'EUR')
        ");

        /**
         * Existing table: tenant_subscriptions
         */
        $this->addSql("
            ALTER TABLE tenant_subscriptions
                ADD base_price_net NUMERIC(10, 2) DEFAULT NULL,
                ADD addons_price_net NUMERIC(10, 2) DEFAULT NULL,
                ADD discount_net NUMERIC(10, 2) DEFAULT NULL,
                ADD tax_amount NUMERIC(10, 2) DEFAULT NULL,
                ADD total_gross NUMERIC(10, 2) DEFAULT NULL,
                ADD modules_snapshot JSON DEFAULT NULL,
                ADD addons_snapshot JSON DEFAULT NULL,
                ADD limits_snapshot JSON DEFAULT NULL
        ");
    }

    public function down(Schema $schema): void
    {
        /**
         * Drop foreign keys first.
         */
        $this->addSql('ALTER TABLE tenant_addons DROP FOREIGN KEY FK_FACE426E9033212A');
        $this->addSql('ALTER TABLE tenant_addons DROP FOREIGN KEY FK_FACE426E9A1887DC');
        $this->addSql('ALTER TABLE tenant_addons DROP FOREIGN KEY FK_FACE426ECC642678');

        /**
         * Drop new tables.
         */
        $this->addSql('DROP TABLE tenant_addons');
        $this->addSql('DROP TABLE platform_addons');

        /**
         * Revert modules.
         */
        $this->addSql("
            ALTER TABLE modules
                ADD is_core_module TINYINT NOT NULL DEFAULT 0,
                DROP short_description,
                DROP category,
                DROP icon,
                DROP color,
                DROP is_core,
                DROP is_public,
                DROP is_bookable,
                DROP is_addon,
                DROP is_coming_soon,
                DROP is_beta,
                DROP requires_module_keys,
                DROP conflicts_with_module_keys,
                DROP default_included_in_plans,
                DROP monthly_price_net,
                DROP yearly_price_net,
                DROP setup_fee_net,
                DROP tax_rate,
                DROP currency,
                DROP trial_available,
                DROP trial_days,
                DROP sort_order,
                DROP created_at,
                DROP updated_at
        ");

        /**
         * Revert subscription_plans.
         */
        $this->addSql("
            ALTER TABLE subscription_plans
                DROP badge,
                DROP included_module_keys,
                DROP included_addon_keys,
                DROP limits_json,
                DROP is_public,
                DROP is_popular
        ");

        /**
         * Revert tenant_modules.
         */
        $this->addSql("
            ALTER TABLE tenant_modules
                ADD enabled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                DROP source,
                DROP module_status,
                DROP is_included_in_plan,
                DROP is_paid_addon,
                DROP monthly_price_net,
                DROP yearly_price_net,
                DROP setup_fee_net,
                DROP currency,
                DROP limits_json,
                DROP settings_json,
                DROP activated_at,
                DROP deactivated_at,
                DROP trial_ends_at,
                DROP cancelled_at,
                DROP updated_at,
                DROP created_at
        ");

        /**
         * Revert tenant_subscriptions.
         */
        $this->addSql("
            ALTER TABLE tenant_subscriptions
                DROP base_price_net,
                DROP addons_price_net,
                DROP discount_net,
                DROP tax_amount,
                DROP total_gross,
                DROP modules_snapshot,
                DROP addons_snapshot,
                DROP limits_snapshot
        ");
    }
}
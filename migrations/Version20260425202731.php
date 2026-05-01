<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260425202731 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE platform_billing_settings (id INT AUTO_INCREMENT NOT NULL, company_name VARCHAR(180) NOT NULL, legal_name VARCHAR(180) DEFAULT NULL, street VARCHAR(255) DEFAULT NULL, house_number VARCHAR(20) DEFAULT NULL, postal_code VARCHAR(20) DEFAULT NULL, city VARCHAR(100) DEFAULT NULL, country VARCHAR(3) NOT NULL, email VARCHAR(180) DEFAULT NULL, phone VARCHAR(50) DEFAULT NULL, website VARCHAR(255) DEFAULT NULL, tax_number VARCHAR(80) DEFAULT NULL, vat_id VARCHAR(80) DEFAULT NULL, commercial_register VARCHAR(120) DEFAULT NULL, commercial_register_number VARCHAR(80) DEFAULT NULL, bank_name VARCHAR(120) DEFAULT NULL, iban VARCHAR(60) DEFAULT NULL, bic VARCHAR(20) DEFAULT NULL, account_holder VARCHAR(180) DEFAULT NULL, invoice_prefix VARCHAR(20) NOT NULL, default_payment_due_days INT NOT NULL, invoice_footer_text LONGTEXT DEFAULT NULL, invoice_payment_terms LONGTEXT DEFAULT NULL, is_vat_enabled TINYINT NOT NULL, default_vat_rate NUMERIC(5, 2) NOT NULL, default_currency VARCHAR(3) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE platform_invoice_items (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, quantity NUMERIC(10, 2) NOT NULL, unit_price_net NUMERIC(10, 2) NOT NULL, tax_rate NUMERIC(5, 2) NOT NULL, total_net NUMERIC(10, 2) NOT NULL, total_tax NUMERIC(10, 2) NOT NULL, total_gross NUMERIC(10, 2) NOT NULL, period_start DATE DEFAULT NULL, period_end DATE DEFAULT NULL, sort_order INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, invoice_id INT NOT NULL, INDEX IDX_D4E179442989F1FD (invoice_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE platform_invoices (id INT AUTO_INCREMENT NOT NULL, invoice_number VARCHAR(50) DEFAULT NULL, status VARCHAR(20) NOT NULL, payment_status VARCHAR(20) NOT NULL, invoice_date DATE NOT NULL, due_date DATE DEFAULT NULL, paid_at DATETIME DEFAULT NULL, cancelled_at DATETIME DEFAULT NULL, net_amount NUMERIC(10, 2) NOT NULL, tax_amount NUMERIC(10, 2) NOT NULL, gross_amount NUMERIC(10, 2) NOT NULL, currency VARCHAR(3) NOT NULL, customer_snapshot JSON DEFAULT NULL, provider VARCHAR(20) NOT NULL, external_invoice_id VARCHAR(120) DEFAULT NULL, external_url VARCHAR(500) DEFAULT NULL, pdf_path VARCHAR(500) DEFAULT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, subscription_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_EF5F2F872DA68207 (invoice_number), INDEX IDX_EF5F2F879033212A (tenant_id), INDEX IDX_EF5F2F879A1887DC (subscription_id), INDEX IDX_EF5F2F872DA68207 (invoice_number), INDEX IDX_EF5F2F877B00651C (status), INDEX IDX_EF5F2F875E38FE8A (payment_status), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE platform_payments (id INT AUTO_INCREMENT NOT NULL, provider VARCHAR(30) NOT NULL, provider_payment_id VARCHAR(120) DEFAULT NULL, amount NUMERIC(10, 2) NOT NULL, currency VARCHAR(3) NOT NULL, status VARCHAR(20) NOT NULL, paid_at DATETIME DEFAULT NULL, failed_at DATETIME DEFAULT NULL, failure_reason LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, invoice_id INT DEFAULT NULL, INDEX IDX_E0A29B209033212A (tenant_id), INDEX IDX_E0A29B202989F1FD (invoice_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE platform_invoice_items ADD CONSTRAINT FK_D4E179442989F1FD FOREIGN KEY (invoice_id) REFERENCES platform_invoices (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE platform_invoices ADD CONSTRAINT FK_EF5F2F879033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE platform_invoices ADD CONSTRAINT FK_EF5F2F879A1887DC FOREIGN KEY (subscription_id) REFERENCES tenant_subscriptions (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE platform_payments ADD CONSTRAINT FK_E0A29B209033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE platform_payments ADD CONSTRAINT FK_E0A29B202989F1FD FOREIGN KEY (invoice_id) REFERENCES platform_invoices (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE subscription_plans ADD `key` VARCHAR(100) DEFAULT NULL, ADD sort_order INT NOT NULL DEFAULT 0, ADD monthly_price_net NUMERIC(10, 2) DEFAULT NULL, ADD yearly_price_net NUMERIC(10, 2) DEFAULT NULL, ADD setup_fee_net NUMERIC(10, 2) DEFAULT NULL, ADD tax_rate NUMERIC(5, 2) NOT NULL DEFAULT 19.00, ADD currency VARCHAR(3) NOT NULL DEFAULT \'EUR\', ADD user_limit INT DEFAULT NULL, ADD lead_limit INT DEFAULT NULL, ADD vehicle_limit INT DEFAULT NULL, ADD api_request_limit INT DEFAULT NULL, ADD includes_json JSON DEFAULT NULL, ADD support_level VARCHAR(100) DEFAULT NULL, ADD is_custom TINYINT NOT NULL DEFAULT 0, ADD created_at DATETIME DEFAULT CURRENT_TIMESTAMP, ADD updated_at DATETIME DEFAULT NULL, CHANGE name name VARCHAR(150) NOT NULL');
        $this->addSql('UPDATE subscription_plans SET monthly_price_net = price_monthly, yearly_price_net = price_yearly');
        $this->addSql('UPDATE subscription_plans SET includes_json = JSON_OBJECT(\'modules\', included_modules)');
        $this->addSql('UPDATE subscription_plans SET `key` = LOWER(REPLACE(name, \' \', \'_\')) WHERE `key` IS NULL');
        $this->addSql('ALTER TABLE subscription_plans MODIFY `key` VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE subscription_plans DROP price_monthly, DROP price_yearly, DROP included_modules');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CF5F99A28A90ABA9 ON subscription_plans (`key`)');
        $this->addSql('ALTER TABLE tenant_subscriptions ADD billing_interval VARCHAR(20) NOT NULL DEFAULT \'monthly\', ADD payment_status VARCHAR(20) NOT NULL DEFAULT \'open\', ADD current_period_start DATE DEFAULT NULL, ADD current_period_end DATE DEFAULT NULL, ADD trial_ends_at DATE DEFAULT NULL, ADD cancelled_at DATE DEFAULT NULL, ADD ends_at DATE DEFAULT NULL, ADD next_billing_at DATE DEFAULT NULL, ADD price_net NUMERIC(10, 2) DEFAULT NULL, ADD tax_rate NUMERIC(5, 2) NOT NULL DEFAULT 19.00, ADD price_gross NUMERIC(10, 2) DEFAULT NULL, ADD currency VARCHAR(3) NOT NULL DEFAULT \'EUR\', ADD notes LONGTEXT DEFAULT NULL, ADD updated_at DATETIME DEFAULT NULL');
        $this->addSql('UPDATE tenant_subscriptions SET current_period_start = start_date, current_period_end = end_date');
        $this->addSql('ALTER TABLE tenant_subscriptions DROP start_date, DROP end_date');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE platform_invoice_items DROP FOREIGN KEY FK_D4E179442989F1FD');
        $this->addSql('ALTER TABLE platform_invoices DROP FOREIGN KEY FK_EF5F2F879033212A');
        $this->addSql('ALTER TABLE platform_invoices DROP FOREIGN KEY FK_EF5F2F879A1887DC');
        $this->addSql('ALTER TABLE platform_payments DROP FOREIGN KEY FK_E0A29B209033212A');
        $this->addSql('ALTER TABLE platform_payments DROP FOREIGN KEY FK_E0A29B202989F1FD');
        $this->addSql('DROP TABLE platform_billing_settings');
        $this->addSql('DROP TABLE platform_invoice_items');
        $this->addSql('DROP TABLE platform_invoices');
        $this->addSql('DROP TABLE platform_payments');
        $this->addSql('DROP INDEX UNIQ_CF5F99A28A90ABA9 ON subscription_plans');
        $this->addSql('ALTER TABLE subscription_plans ADD price_monthly NUMERIC(10, 2) NOT NULL, ADD price_yearly NUMERIC(10, 2) DEFAULT NULL, ADD included_modules JSON NOT NULL, CHANGE name name VARCHAR(100) NOT NULL');
        $this->addSql('UPDATE subscription_plans SET price_monthly = monthly_price_net, price_yearly = yearly_price_net, included_modules = JSON_EXTRACT(includes_json, \'$.modules\')');
        $this->addSql('ALTER TABLE subscription_plans DROP `key`, DROP sort_order, DROP monthly_price_net, DROP yearly_price_net, DROP setup_fee_net, DROP tax_rate, DROP currency, DROP user_limit, DROP lead_limit, DROP vehicle_limit, DROP api_request_limit, DROP includes_json, DROP support_level, DROP is_custom, DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE tenant_subscriptions ADD start_date DATE NOT NULL, ADD end_date DATE DEFAULT NULL');
        $this->addSql('UPDATE tenant_subscriptions SET start_date = current_period_start, end_date = current_period_end');
        $this->addSql('ALTER TABLE tenant_subscriptions DROP billing_interval, DROP payment_status, DROP current_period_start, DROP current_period_end, DROP trial_ends_at, DROP cancelled_at, DROP ends_at, DROP next_billing_at, DROP price_net, DROP tax_rate, DROP price_gross, DROP currency, DROP notes, DROP updated_at');
    }
}

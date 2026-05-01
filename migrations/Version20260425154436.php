<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260425154436 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE invoice_external_references (id INT AUTO_INCREMENT NOT NULL, provider VARCHAR(30) NOT NULL, external_invoice_id VARCHAR(255) DEFAULT NULL, external_contact_id VARCHAR(255) DEFAULT NULL, external_document_id VARCHAR(255) DEFAULT NULL, external_url VARCHAR(500) DEFAULT NULL, sync_status VARCHAR(30) NOT NULL, last_synced_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, invoice_id BINARY(16) NOT NULL, INDEX IDX_75198B922989F1FD (invoice_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE invoice_integrations (id INT AUTO_INCREMENT NOT NULL, provider VARCHAR(30) NOT NULL, status VARCHAR(20) NOT NULL, encrypted_credentials LONGTEXT DEFAULT NULL, settings_json JSON DEFAULT NULL, last_success_at DATETIME DEFAULT NULL, last_error_at DATETIME DEFAULT NULL, last_error_message LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, INDEX IDX_C3E943DE9033212A (tenant_id), UNIQUE INDEX UNIQ_C3E943DE9033212A92C4739C (tenant_id, provider), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE invoice_items (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, quantity NUMERIC(10, 2) NOT NULL, unit_price_net NUMERIC(10, 2) NOT NULL, tax_rate NUMERIC(5, 2) NOT NULL, total_net NUMERIC(10, 2) NOT NULL, total_tax NUMERIC(10, 2) NOT NULL, total_gross NUMERIC(10, 2) NOT NULL, sort_order INT NOT NULL, created_at DATETIME NOT NULL, invoice_id BINARY(16) NOT NULL, INDEX IDX_DCC4B9F82989F1FD (invoice_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE invoice_number_ranges (id INT AUTO_INCREMENT NOT NULL, prefix VARCHAR(20) NOT NULL, next_number INT NOT NULL, suffix VARCHAR(20) DEFAULT NULL, year INT NOT NULL, padding INT NOT NULL, is_active TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, INDEX IDX_D64EC06E9033212A (tenant_id), UNIQUE INDEX UNIQ_D64EC06E9033212ABB827337 (tenant_id, year), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE invoice_sync_logs (id INT AUTO_INCREMENT NOT NULL, provider VARCHAR(30) NOT NULL, action VARCHAR(100) NOT NULL, status VARCHAR(20) NOT NULL, request_payload JSON DEFAULT NULL, response_payload JSON DEFAULT NULL, error_message LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, tenant_id BINARY(16) NOT NULL, invoice_id BINARY(16) DEFAULT NULL, INDEX IDX_C7F69B8F9033212A (tenant_id), INDEX IDX_C7F69B8F2989F1FD (invoice_id), INDEX IDX_C7F69B8F9033212A8B8E8428 (tenant_id, created_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE invoices (id BINARY(16) NOT NULL, provider VARCHAR(30) NOT NULL, status VARCHAR(30) NOT NULL, payment_status VARCHAR(30) NOT NULL, sync_status VARCHAR(30) NOT NULL, invoice_number VARCHAR(50) DEFAULT NULL, invoice_date DATE NOT NULL, due_date DATE DEFAULT NULL, net_amount NUMERIC(10, 2) NOT NULL, tax_amount NUMERIC(10, 2) NOT NULL, gross_amount NUMERIC(10, 2) NOT NULL, currency VARCHAR(3) NOT NULL, customer_name_snapshot VARCHAR(255) DEFAULT NULL, customer_email_snapshot VARCHAR(180) DEFAULT NULL, customer_address_snapshot LONGTEXT DEFAULT NULL, vehicle_snapshot JSON DEFAULT NULL, notes LONGTEXT DEFAULT NULL, terms_text LONGTEXT DEFAULT NULL, footer_text LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, customer_id BINARY(16) DEFAULT NULL, vehicle_id BINARY(16) DEFAULT NULL, order_id BINARY(16) DEFAULT NULL, quote_id BINARY(16) DEFAULT NULL, created_by_id BINARY(16) DEFAULT NULL, INDEX IDX_6A2F2F959033212A (tenant_id), INDEX IDX_6A2F2F959395C3F3 (customer_id), INDEX IDX_6A2F2F95545317D1 (vehicle_id), INDEX IDX_6A2F2F958D9F6D38 (order_id), INDEX IDX_6A2F2F95DB805178 (quote_id), INDEX IDX_6A2F2F95B03A8386 (created_by_id), INDEX IDX_6A2F2F959033212A7B00651C (tenant_id, status), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE invoice_external_references ADD CONSTRAINT FK_75198B922989F1FD FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE invoice_integrations ADD CONSTRAINT FK_C3E943DE9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE invoice_items ADD CONSTRAINT FK_DCC4B9F82989F1FD FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE invoice_number_ranges ADD CONSTRAINT FK_D64EC06E9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE invoice_sync_logs ADD CONSTRAINT FK_C7F69B8F9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE invoice_sync_logs ADD CONSTRAINT FK_C7F69B8F2989F1FD FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE invoices ADD CONSTRAINT FK_6A2F2F959033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE invoices ADD CONSTRAINT FK_6A2F2F959395C3F3 FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE invoices ADD CONSTRAINT FK_6A2F2F95545317D1 FOREIGN KEY (vehicle_id) REFERENCES vehicles (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE invoices ADD CONSTRAINT FK_6A2F2F958D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE invoices ADD CONSTRAINT FK_6A2F2F95DB805178 FOREIGN KEY (quote_id) REFERENCES quotes (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE invoices ADD CONSTRAINT FK_6A2F2F95B03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE invoice_external_references DROP FOREIGN KEY FK_75198B922989F1FD');
        $this->addSql('ALTER TABLE invoice_integrations DROP FOREIGN KEY FK_C3E943DE9033212A');
        $this->addSql('ALTER TABLE invoice_items DROP FOREIGN KEY FK_DCC4B9F82989F1FD');
        $this->addSql('ALTER TABLE invoice_number_ranges DROP FOREIGN KEY FK_D64EC06E9033212A');
        $this->addSql('ALTER TABLE invoice_sync_logs DROP FOREIGN KEY FK_C7F69B8F9033212A');
        $this->addSql('ALTER TABLE invoice_sync_logs DROP FOREIGN KEY FK_C7F69B8F2989F1FD');
        $this->addSql('ALTER TABLE invoices DROP FOREIGN KEY FK_6A2F2F959033212A');
        $this->addSql('ALTER TABLE invoices DROP FOREIGN KEY FK_6A2F2F959395C3F3');
        $this->addSql('ALTER TABLE invoices DROP FOREIGN KEY FK_6A2F2F95545317D1');
        $this->addSql('ALTER TABLE invoices DROP FOREIGN KEY FK_6A2F2F958D9F6D38');
        $this->addSql('ALTER TABLE invoices DROP FOREIGN KEY FK_6A2F2F95DB805178');
        $this->addSql('ALTER TABLE invoices DROP FOREIGN KEY FK_6A2F2F95B03A8386');
        $this->addSql('DROP TABLE invoice_external_references');
        $this->addSql('DROP TABLE invoice_integrations');
        $this->addSql('DROP TABLE invoice_items');
        $this->addSql('DROP TABLE invoice_number_ranges');
        $this->addSql('DROP TABLE invoice_sync_logs');
        $this->addSql('DROP TABLE invoices');
    }
}

<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260426025012 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 8: payments, payment_provider_connections, payment_transactions';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE payments (
            id BINARY(16) NOT NULL,
            tenant_id BINARY(16) NOT NULL,
            customer_id BINARY(16) DEFAULT NULL,
            order_id BINARY(16) DEFAULT NULL,
            invoice_id BINARY(16) DEFAULT NULL,
            quote_id BINARY(16) DEFAULT NULL,
            amount NUMERIC(10, 2) NOT NULL,
            currency VARCHAR(3) NOT NULL,
            status VARCHAR(20) NOT NULL,
            payment_method VARCHAR(30) NOT NULL,
            description VARCHAR(255) DEFAULT NULL,
            public_token VARCHAR(64) NOT NULL,
            expires_at DATETIME DEFAULT NULL,
            paid_at DATETIME DEFAULT NULL,
            provider_transaction_id VARCHAR(255) DEFAULT NULL,
            notes LONGTEXT DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            UNIQUE INDEX UNIQ_65D29B32AE981E3B (public_token),
            INDEX IDX_65D29B329033212A (tenant_id),
            INDEX IDX_65D29B329395C3F3 (customer_id),
            INDEX IDX_65D29B328D9F6D38 (order_id),
            INDEX IDX_65D29B322989F1FD (invoice_id),
            INDEX IDX_65D29B32DB805178 (quote_id),
            INDEX IDX_65D29B329033212A7B00651C (tenant_id, status),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("CREATE TABLE payment_provider_connections (
            id INT AUTO_INCREMENT NOT NULL,
            tenant_id BINARY(16) NOT NULL,
            provider VARCHAR(30) NOT NULL,
            is_active TINYINT(1) NOT NULL,
            credentials_json JSON DEFAULT NULL,
            webhook_secret VARCHAR(255) DEFAULT NULL,
            bank_details LONGTEXT DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            INDEX IDX_7120B6DE9033212A (tenant_id),
            UNIQUE INDEX UNIQ_7120B6DE9033212A92C4739C (tenant_id, provider),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("CREATE TABLE payment_transactions (
            id INT AUTO_INCREMENT NOT NULL,
            payment_id BINARY(16) NOT NULL,
            provider VARCHAR(30) NOT NULL,
            external_id VARCHAR(255) DEFAULT NULL,
            status VARCHAR(20) NOT NULL,
            amount NUMERIC(10, 2) NOT NULL,
            raw_response JSON DEFAULT NULL,
            created_at DATETIME NOT NULL,
            INDEX IDX_8C58AD564C3A3BB (payment_id),
            INDEX IDX_8C58AD564C3A3BB7B00651C (payment_id, status),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("ALTER TABLE payments ADD CONSTRAINT FK_65D29B329033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE");
        $this->addSql("ALTER TABLE payments ADD CONSTRAINT FK_65D29B329395C3F3 FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL");
        $this->addSql("ALTER TABLE payments ADD CONSTRAINT FK_65D29B328D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE SET NULL");
        $this->addSql("ALTER TABLE payments ADD CONSTRAINT FK_65D29B322989F1FD FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE SET NULL");
        $this->addSql("ALTER TABLE payments ADD CONSTRAINT FK_65D29B32DB805178 FOREIGN KEY (quote_id) REFERENCES quotes (id) ON DELETE SET NULL");
        $this->addSql("ALTER TABLE payment_provider_connections ADD CONSTRAINT FK_7120B6DE9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE");
        $this->addSql("ALTER TABLE payment_transactions ADD CONSTRAINT FK_8C58AD564C3A3BB FOREIGN KEY (payment_id) REFERENCES payments (id) ON DELETE CASCADE");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE payments DROP FOREIGN KEY FK_65D29B329033212A");
        $this->addSql("ALTER TABLE payments DROP FOREIGN KEY FK_65D29B329395C3F3");
        $this->addSql("ALTER TABLE payments DROP FOREIGN KEY FK_65D29B328D9F6D38");
        $this->addSql("ALTER TABLE payments DROP FOREIGN KEY FK_65D29B322989F1FD");
        $this->addSql("ALTER TABLE payments DROP FOREIGN KEY FK_65D29B32DB805178");
        $this->addSql("ALTER TABLE payment_provider_connections DROP FOREIGN KEY FK_7120B6DE9033212A");
        $this->addSql("ALTER TABLE payment_transactions DROP FOREIGN KEY FK_8C58AD564C3A3BB");
        $this->addSql("DROP TABLE payments");
        $this->addSql("DROP TABLE payment_provider_connections");
        $this->addSql("DROP TABLE payment_transactions");
    }
}

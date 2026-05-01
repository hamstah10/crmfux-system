<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260425144859 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE appointments (id BINARY(16) NOT NULL, title VARCHAR(255) NOT NULL, scheduled_at DATETIME NOT NULL, duration_minutes INT DEFAULT 60 NOT NULL, status VARCHAR(30) NOT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, tenant_id BINARY(16) NOT NULL, customer_id BINARY(16) DEFAULT NULL, vehicle_id BINARY(16) DEFAULT NULL, INDEX IDX_6A41727A9033212A (tenant_id), INDEX IDX_6A41727A9395C3F3 (customer_id), INDEX IDX_6A41727A545317D1 (vehicle_id), INDEX IDX_6A41727A9033212A9CC65F6 (tenant_id, scheduled_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE customers (id BINARY(16) NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, email VARCHAR(180) DEFAULT NULL, phone VARCHAR(50) DEFAULT NULL, street VARCHAR(255) DEFAULT NULL, zip VARCHAR(10) DEFAULT NULL, city VARCHAR(100) DEFAULT NULL, company VARCHAR(100) DEFAULT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, INDEX IDX_62534E219033212A (tenant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE follow_ups (id INT AUTO_INCREMENT NOT NULL, description LONGTEXT NOT NULL, due_at DATETIME NOT NULL, is_done TINYINT NOT NULL, created_at DATETIME NOT NULL, tenant_id BINARY(16) NOT NULL, assigned_to_id BINARY(16) DEFAULT NULL, lead_id BINARY(16) DEFAULT NULL, customer_id BINARY(16) DEFAULT NULL, INDEX IDX_E2CCAC3E9033212A (tenant_id), INDEX IDX_E2CCAC3EF4BD7827 (assigned_to_id), INDEX IDX_E2CCAC3E55458D (lead_id), INDEX IDX_E2CCAC3E9395C3F3 (customer_id), INDEX IDX_E2CCAC3E9033212A5303022F85DECE8A (tenant_id, due_at, is_done), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE leads (id BINARY(16) NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, email VARCHAR(180) DEFAULT NULL, phone VARCHAR(50) DEFAULT NULL, source VARCHAR(100) DEFAULT NULL, status VARCHAR(30) NOT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, customer_id BINARY(16) DEFAULT NULL, INDEX IDX_179045529033212A (tenant_id), INDEX IDX_179045529395C3F3 (customer_id), INDEX IDX_179045529033212A7B00651C (tenant_id, status), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE notes (id INT AUTO_INCREMENT NOT NULL, entity_type VARCHAR(50) NOT NULL, entity_id VARCHAR(100) NOT NULL, content LONGTEXT NOT NULL, created_at DATETIME NOT NULL, tenant_id BINARY(16) NOT NULL, author_id BINARY(16) DEFAULT NULL, INDEX IDX_11BA68C9033212A (tenant_id), INDEX IDX_11BA68CF675F31B (author_id), INDEX IDX_11BA68C9033212AC412EE0281257D5D (tenant_id, entity_type, entity_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE orders (id BINARY(16) NOT NULL, order_number VARCHAR(50) DEFAULT NULL, status VARCHAR(30) NOT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, customer_id BINARY(16) DEFAULT NULL, vehicle_id BINARY(16) DEFAULT NULL, quote_id BINARY(16) DEFAULT NULL, INDEX IDX_E52FFDEE9033212A (tenant_id), INDEX IDX_E52FFDEE9395C3F3 (customer_id), INDEX IDX_E52FFDEE545317D1 (vehicle_id), INDEX IDX_E52FFDEEDB805178 (quote_id), INDEX IDX_E52FFDEE9033212A7B00651C (tenant_id, status), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE quote_items (id INT AUTO_INCREMENT NOT NULL, description LONGTEXT NOT NULL, quantity NUMERIC(10, 2) NOT NULL, unit_price NUMERIC(10, 2) NOT NULL, tax_rate NUMERIC(5, 2) NOT NULL, position INT DEFAULT 0 NOT NULL, quote_id BINARY(16) NOT NULL, INDEX IDX_ECE1642CDB805178 (quote_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE quotes (id BINARY(16) NOT NULL, quote_number VARCHAR(50) DEFAULT NULL, status VARCHAR(30) NOT NULL, valid_until DATE DEFAULT NULL, notes LONGTEXT DEFAULT NULL, total_net NUMERIC(10, 2) NOT NULL, total_gross NUMERIC(10, 2) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, customer_id BINARY(16) DEFAULT NULL, vehicle_id BINARY(16) DEFAULT NULL, INDEX IDX_A1B588C59033212A (tenant_id), INDEX IDX_A1B588C59395C3F3 (customer_id), INDEX IDX_A1B588C5545317D1 (vehicle_id), INDEX IDX_A1B588C59033212A7B00651C (tenant_id, status), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE vehicles (id BINARY(16) NOT NULL, make VARCHAR(100) NOT NULL, model VARCHAR(100) NOT NULL, year INT DEFAULT NULL, vin VARCHAR(50) DEFAULT NULL, license_plate VARCHAR(20) DEFAULT NULL, engine_code VARCHAR(50) DEFAULT NULL, fuel_type VARCHAR(30) DEFAULT NULL, horse_power INT DEFAULT NULL, torque_nm INT DEFAULT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, customer_id BINARY(16) DEFAULT NULL, INDEX IDX_1FCE69FA9395C3F3 (customer_id), INDEX IDX_1FCE69FA9033212A (tenant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE appointments ADD CONSTRAINT FK_6A41727A9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE appointments ADD CONSTRAINT FK_6A41727A9395C3F3 FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE appointments ADD CONSTRAINT FK_6A41727A545317D1 FOREIGN KEY (vehicle_id) REFERENCES vehicles (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE customers ADD CONSTRAINT FK_62534E219033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE follow_ups ADD CONSTRAINT FK_E2CCAC3E9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE follow_ups ADD CONSTRAINT FK_E2CCAC3EF4BD7827 FOREIGN KEY (assigned_to_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE follow_ups ADD CONSTRAINT FK_E2CCAC3E55458D FOREIGN KEY (lead_id) REFERENCES leads (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE follow_ups ADD CONSTRAINT FK_E2CCAC3E9395C3F3 FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE leads ADD CONSTRAINT FK_179045529033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE leads ADD CONSTRAINT FK_179045529395C3F3 FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE notes ADD CONSTRAINT FK_11BA68C9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE notes ADD CONSTRAINT FK_11BA68CF675F31B FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE orders ADD CONSTRAINT FK_E52FFDEE9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE orders ADD CONSTRAINT FK_E52FFDEE9395C3F3 FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE orders ADD CONSTRAINT FK_E52FFDEE545317D1 FOREIGN KEY (vehicle_id) REFERENCES vehicles (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE orders ADD CONSTRAINT FK_E52FFDEEDB805178 FOREIGN KEY (quote_id) REFERENCES quotes (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE quote_items ADD CONSTRAINT FK_ECE1642CDB805178 FOREIGN KEY (quote_id) REFERENCES quotes (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE quotes ADD CONSTRAINT FK_A1B588C59033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE quotes ADD CONSTRAINT FK_A1B588C59395C3F3 FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE quotes ADD CONSTRAINT FK_A1B588C5545317D1 FOREIGN KEY (vehicle_id) REFERENCES vehicles (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE vehicles ADD CONSTRAINT FK_1FCE69FA9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE vehicles ADD CONSTRAINT FK_1FCE69FA9395C3F3 FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE appointments DROP FOREIGN KEY FK_6A41727A9033212A');
        $this->addSql('ALTER TABLE appointments DROP FOREIGN KEY FK_6A41727A9395C3F3');
        $this->addSql('ALTER TABLE appointments DROP FOREIGN KEY FK_6A41727A545317D1');
        $this->addSql('ALTER TABLE customers DROP FOREIGN KEY FK_62534E219033212A');
        $this->addSql('ALTER TABLE follow_ups DROP FOREIGN KEY FK_E2CCAC3E9033212A');
        $this->addSql('ALTER TABLE follow_ups DROP FOREIGN KEY FK_E2CCAC3EF4BD7827');
        $this->addSql('ALTER TABLE follow_ups DROP FOREIGN KEY FK_E2CCAC3E55458D');
        $this->addSql('ALTER TABLE follow_ups DROP FOREIGN KEY FK_E2CCAC3E9395C3F3');
        $this->addSql('ALTER TABLE leads DROP FOREIGN KEY FK_179045529033212A');
        $this->addSql('ALTER TABLE leads DROP FOREIGN KEY FK_179045529395C3F3');
        $this->addSql('ALTER TABLE notes DROP FOREIGN KEY FK_11BA68C9033212A');
        $this->addSql('ALTER TABLE notes DROP FOREIGN KEY FK_11BA68CF675F31B');
        $this->addSql('ALTER TABLE orders DROP FOREIGN KEY FK_E52FFDEE9033212A');
        $this->addSql('ALTER TABLE orders DROP FOREIGN KEY FK_E52FFDEE9395C3F3');
        $this->addSql('ALTER TABLE orders DROP FOREIGN KEY FK_E52FFDEE545317D1');
        $this->addSql('ALTER TABLE orders DROP FOREIGN KEY FK_E52FFDEEDB805178');
        $this->addSql('ALTER TABLE quote_items DROP FOREIGN KEY FK_ECE1642CDB805178');
        $this->addSql('ALTER TABLE quotes DROP FOREIGN KEY FK_A1B588C59033212A');
        $this->addSql('ALTER TABLE quotes DROP FOREIGN KEY FK_A1B588C59395C3F3');
        $this->addSql('ALTER TABLE quotes DROP FOREIGN KEY FK_A1B588C5545317D1');
        $this->addSql('ALTER TABLE vehicles DROP FOREIGN KEY FK_1FCE69FA9033212A');
        $this->addSql('ALTER TABLE vehicles DROP FOREIGN KEY FK_1FCE69FA9395C3F3');
        $this->addSql('DROP TABLE appointments');
        $this->addSql('DROP TABLE customers');
        $this->addSql('DROP TABLE follow_ups');
        $this->addSql('DROP TABLE leads');
        $this->addSql('DROP TABLE notes');
        $this->addSql('DROP TABLE orders');
        $this->addSql('DROP TABLE quote_items');
        $this->addSql('DROP TABLE quotes');
        $this->addSql('DROP TABLE vehicles');
    }
}

<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260425164751 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE appointments ADD ends_at DATETIME DEFAULT NULL, ADD location VARCHAR(255) DEFAULT NULL, ADD description LONGTEXT DEFAULT NULL, ADD reminder_at DATETIME DEFAULT NULL, ADD is_reminder_sent TINYINT NOT NULL DEFAULT 0');
        $this->addSql('ALTER TABLE customers ADD customer_number VARCHAR(30) DEFAULT NULL, ADD customer_type VARCHAR(20) NOT NULL DEFAULT \'private\', ADD salutation VARCHAR(20) DEFAULT NULL, ADD contact_person VARCHAR(100) DEFAULT NULL, ADD mobile VARCHAR(50) DEFAULT NULL, ADD house_number VARCHAR(20) DEFAULT NULL, ADD address_line2 VARCHAR(255) DEFAULT NULL, ADD state VARCHAR(100) DEFAULT NULL, ADD country VARCHAR(3) NOT NULL DEFAULT \'DE\', ADD tax_number VARCHAR(50) DEFAULT NULL, ADD vat_id VARCHAR(50) DEFAULT NULL, ADD preferred_contact_method VARCHAR(30) DEFAULT NULL, ADD tags JSON DEFAULT NULL, CHANGE first_name first_name VARCHAR(100) DEFAULT NULL, CHANGE last_name last_name VARCHAR(100) DEFAULT NULL, CHANGE zip zip VARCHAR(20) DEFAULT NULL, CHANGE company company VARCHAR(150) DEFAULT NULL');
        $this->addSql('ALTER TABLE invoice_number_ranges ADD reset_yearly TINYINT NOT NULL DEFAULT 1, ADD format_pattern VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE invoices ADD tenant_company_snapshot JSON DEFAULT NULL, ADD tenant_address_snapshot JSON DEFAULT NULL, ADD tenant_tax_snapshot JSON DEFAULT NULL, ADD tenant_bank_snapshot JSON DEFAULT NULL, ADD pdf_path VARCHAR(500) DEFAULT NULL, ADD sent_at DATETIME DEFAULT NULL, ADD paid_at DATETIME DEFAULT NULL, ADD cancelled_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE leads ADD lead_number VARCHAR(30) DEFAULT NULL, ADD salutation VARCHAR(20) DEFAULT NULL, ADD company_name VARCHAR(150) DEFAULT NULL, ADD mobile VARCHAR(50) DEFAULT NULL, ADD source_detail VARCHAR(100) DEFAULT NULL, ADD campaign VARCHAR(100) DEFAULT NULL, ADD referrer_url VARCHAR(500) DEFAULT NULL, ADD street VARCHAR(255) DEFAULT NULL, ADD house_number VARCHAR(20) DEFAULT NULL, ADD postal_code VARCHAR(20) DEFAULT NULL, ADD city VARCHAR(100) DEFAULT NULL, ADD country VARCHAR(3) NOT NULL DEFAULT \'DE\', ADD vehicle_make VARCHAR(100) DEFAULT NULL, ADD vehicle_model VARCHAR(100) DEFAULT NULL, ADD vehicle_generation VARCHAR(100) DEFAULT NULL, ADD vehicle_year INT DEFAULT NULL, ADD vehicle_fuel_type VARCHAR(30) DEFAULT NULL, ADD vehicle_gearbox VARCHAR(30) DEFAULT NULL, ADD vehicle_vin VARCHAR(50) DEFAULT NULL, ADD vehicle_license_plate VARCHAR(20) DEFAULT NULL, ADD vehicle_mileage INT DEFAULT NULL, ADD requested_stage VARCHAR(50) DEFAULT NULL, ADD requested_service VARCHAR(100) DEFAULT NULL, ADD qualified_at DATETIME DEFAULT NULL, ADD assigned_user_id BINARY(16) DEFAULT NULL, CHANGE first_name first_name VARCHAR(100) DEFAULT NULL, CHANGE last_name last_name VARCHAR(100) DEFAULT NULL, CHANGE source source VARCHAR(50) DEFAULT NULL, CHANGE priority priority VARCHAR(20) NOT NULL DEFAULT \'normal\'');
        $this->addSql('ALTER TABLE leads ADD CONSTRAINT FK_17904552ADF66B1A FOREIGN KEY (assigned_user_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_17904552ADF66B1A ON leads (assigned_user_id)');
        $this->addSql('ALTER TABLE orders ADD currency VARCHAR(3) NOT NULL DEFAULT \'EUR\', ADD subtotal_net NUMERIC(10, 2) DEFAULT NULL, ADD tax_amount NUMERIC(10, 2) DEFAULT NULL, ADD started_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE quote_items ADD service_type VARCHAR(100) DEFAULT NULL, ADD stage VARCHAR(30) DEFAULT NULL, ADD total_net NUMERIC(10, 2) NOT NULL DEFAULT \'0.00\', ADD total_tax NUMERIC(10, 2) NOT NULL DEFAULT \'0.00\', ADD total_gross NUMERIC(10, 2) NOT NULL DEFAULT \'0.00\', ADD created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, ADD updated_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE quotes ADD currency VARCHAR(3) NOT NULL DEFAULT \'EUR\', ADD intro_text LONGTEXT DEFAULT NULL, ADD terms_text LONGTEXT DEFAULT NULL, ADD footer_text LONGTEXT DEFAULT NULL, ADD internal_notes LONGTEXT DEFAULT NULL, ADD customer_notes LONGTEXT DEFAULT NULL, ADD discount_amount NUMERIC(10, 2) DEFAULT NULL, ADD discount_percent NUMERIC(5, 2) DEFAULT NULL, ADD public_token VARCHAR(100) DEFAULT NULL, ADD sent_at DATETIME DEFAULT NULL, ADD accepted_at DATETIME DEFAULT NULL, ADD rejected_at DATETIME DEFAULT NULL, ADD public_viewed_at DATETIME DEFAULT NULL, ADD lead_id BINARY(16) DEFAULT NULL, ADD created_by_id BINARY(16) DEFAULT NULL, ADD assigned_user_id BINARY(16) DEFAULT NULL');
        $this->addSql('ALTER TABLE quotes ADD CONSTRAINT FK_A1B588C555458D FOREIGN KEY (lead_id) REFERENCES leads (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE quotes ADD CONSTRAINT FK_A1B588C5B03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE quotes ADD CONSTRAINT FK_A1B588C5ADF66B1A FOREIGN KEY (assigned_user_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_A1B588C5AE981E3B ON quotes (public_token)');
        $this->addSql('CREATE INDEX IDX_A1B588C555458D ON quotes (lead_id)');
        $this->addSql('CREATE INDEX IDX_A1B588C5B03A8386 ON quotes (created_by_id)');
        $this->addSql('CREATE INDEX IDX_A1B588C5ADF66B1A ON quotes (assigned_user_id)');
        $this->addSql('ALTER TABLE tenants ADD company_name VARCHAR(150) DEFAULT NULL, ADD legal_name VARCHAR(150) DEFAULT NULL, ADD trade_name VARCHAR(150) DEFAULT NULL, ADD contact_person_first_name VARCHAR(100) DEFAULT NULL, ADD contact_person_last_name VARCHAR(100) DEFAULT NULL, ADD contact_person_position VARCHAR(100) DEFAULT NULL, ADD mobile VARCHAR(50) DEFAULT NULL, ADD street VARCHAR(255) DEFAULT NULL, ADD house_number VARCHAR(20) DEFAULT NULL, ADD address_line2 VARCHAR(255) DEFAULT NULL, ADD postal_code VARCHAR(20) DEFAULT NULL, ADD city VARCHAR(100) DEFAULT NULL, ADD state VARCHAR(100) DEFAULT NULL, ADD country VARCHAR(3) NOT NULL DEFAULT \'DE\', ADD tax_number VARCHAR(50) DEFAULT NULL, ADD vat_id VARCHAR(50) DEFAULT NULL, ADD commercial_register VARCHAR(100) DEFAULT NULL, ADD commercial_register_number VARCHAR(50) DEFAULT NULL, ADD is_vat_enabled TINYINT NOT NULL DEFAULT 1, ADD default_vat_rate NUMERIC(5, 2) NOT NULL DEFAULT \'19.00\', ADD default_currency VARCHAR(5) NOT NULL DEFAULT \'EUR\', ADD default_locale VARCHAR(10) NOT NULL DEFAULT \'de_DE\', ADD timezone VARCHAR(60) NOT NULL DEFAULT \'Europe/Berlin\', ADD invoice_email VARCHAR(255) DEFAULT NULL, ADD support_email VARCHAR(255) DEFAULT NULL, ADD notification_email VARCHAR(255) DEFAULT NULL, ADD logo_path VARCHAR(500) DEFAULT NULL, ADD primary_color VARCHAR(10) DEFAULT NULL, ADD secondary_color VARCHAR(10) DEFAULT NULL, ADD bank_name VARCHAR(100) DEFAULT NULL, ADD iban VARCHAR(50) DEFAULT NULL, ADD bic VARCHAR(15) DEFAULT NULL, ADD account_holder VARCHAR(150) DEFAULT NULL, ADD invoice_prefix VARCHAR(20) NOT NULL DEFAULT \'RE\', ADD invoice_footer_text LONGTEXT DEFAULT NULL, ADD invoice_payment_terms LONGTEXT DEFAULT NULL, ADD default_payment_due_days INT NOT NULL DEFAULT 7, CHANGE name name VARCHAR(150) NOT NULL');
        $this->addSql('ALTER TABLE users ADD phone VARCHAR(50) DEFAULT NULL, ADD mobile VARCHAR(50) DEFAULT NULL, ADD position VARCHAR(100) DEFAULT NULL, ADD avatar_path VARCHAR(500) DEFAULT NULL, ADD locale VARCHAR(10) NOT NULL DEFAULT \'de_DE\', ADD timezone VARCHAR(60) NOT NULL DEFAULT \'Europe/Berlin\'');
        $this->addSql('ALTER TABLE vehicles ADD series VARCHAR(100) DEFAULT NULL, ADD engine VARCHAR(100) DEFAULT NULL, ADD construction_date DATE DEFAULT NULL, ADD first_registration DATE DEFAULT NULL, ADD drive_type VARCHAR(30) DEFAULT NULL, ADD transmission_code VARCHAR(50) DEFAULT NULL, ADD emission_class VARCHAR(10) DEFAULT NULL, ADD ecu_manufacturer VARCHAR(50) DEFAULT NULL, ADD ecu_software_version VARCHAR(50) DEFAULT NULL, ADD api_source VARCHAR(50) DEFAULT NULL, ADD api_vehicle_id VARCHAR(100) DEFAULT NULL, ADD api_raw_data JSON DEFAULT NULL, CHANGE gearbox_type gearbox_type VARCHAR(30) DEFAULT NULL, CHANGE stage stage VARCHAR(30) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE appointments DROP ends_at, DROP location, DROP description, DROP reminder_at, DROP is_reminder_sent');
        $this->addSql('ALTER TABLE customers DROP customer_number, DROP customer_type, DROP salutation, DROP contact_person, DROP mobile, DROP house_number, DROP address_line2, DROP state, DROP country, DROP tax_number, DROP vat_id, DROP preferred_contact_method, DROP tags, CHANGE first_name first_name VARCHAR(100) NOT NULL, CHANGE last_name last_name VARCHAR(100) NOT NULL, CHANGE company company VARCHAR(100) DEFAULT NULL, CHANGE zip zip VARCHAR(10) DEFAULT NULL');
        $this->addSql('ALTER TABLE invoice_number_ranges DROP reset_yearly, DROP format_pattern');
        $this->addSql('ALTER TABLE invoices DROP tenant_company_snapshot, DROP tenant_address_snapshot, DROP tenant_tax_snapshot, DROP tenant_bank_snapshot, DROP pdf_path, DROP sent_at, DROP paid_at, DROP cancelled_at');
        $this->addSql('ALTER TABLE leads DROP FOREIGN KEY FK_17904552ADF66B1A');
        $this->addSql('DROP INDEX IDX_17904552ADF66B1A ON leads');
        $this->addSql('ALTER TABLE leads DROP lead_number, DROP salutation, DROP company_name, DROP mobile, DROP source_detail, DROP campaign, DROP referrer_url, DROP street, DROP house_number, DROP postal_code, DROP city, DROP country, DROP vehicle_make, DROP vehicle_model, DROP vehicle_generation, DROP vehicle_year, DROP vehicle_fuel_type, DROP vehicle_gearbox, DROP vehicle_vin, DROP vehicle_license_plate, DROP vehicle_mileage, DROP requested_stage, DROP requested_service, DROP qualified_at, DROP assigned_user_id, CHANGE first_name first_name VARCHAR(100) NOT NULL, CHANGE last_name last_name VARCHAR(100) NOT NULL, CHANGE source source VARCHAR(100) DEFAULT NULL, CHANGE priority priority VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE orders DROP currency, DROP subtotal_net, DROP tax_amount, DROP started_at');
        $this->addSql('ALTER TABLE quote_items DROP service_type, DROP stage, DROP total_net, DROP total_tax, DROP total_gross, DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE quotes DROP FOREIGN KEY FK_A1B588C555458D');
        $this->addSql('ALTER TABLE quotes DROP FOREIGN KEY FK_A1B588C5B03A8386');
        $this->addSql('ALTER TABLE quotes DROP FOREIGN KEY FK_A1B588C5ADF66B1A');
        $this->addSql('DROP INDEX UNIQ_A1B588C5AE981E3B ON quotes');
        $this->addSql('DROP INDEX IDX_A1B588C555458D ON quotes');
        $this->addSql('DROP INDEX IDX_A1B588C5B03A8386 ON quotes');
        $this->addSql('DROP INDEX IDX_A1B588C5ADF66B1A ON quotes');
        $this->addSql('ALTER TABLE quotes DROP currency, DROP intro_text, DROP terms_text, DROP footer_text, DROP internal_notes, DROP customer_notes, DROP discount_amount, DROP discount_percent, DROP public_token, DROP sent_at, DROP accepted_at, DROP rejected_at, DROP public_viewed_at, DROP lead_id, DROP created_by_id, DROP assigned_user_id');
        $this->addSql('ALTER TABLE tenants DROP company_name, DROP legal_name, DROP trade_name, DROP contact_person_first_name, DROP contact_person_last_name, DROP contact_person_position, DROP mobile, DROP street, DROP house_number, DROP address_line2, DROP postal_code, DROP city, DROP state, DROP country, DROP tax_number, DROP vat_id, DROP commercial_register, DROP commercial_register_number, DROP is_vat_enabled, DROP default_vat_rate, DROP default_currency, DROP default_locale, DROP timezone, DROP invoice_email, DROP support_email, DROP notification_email, DROP logo_path, DROP primary_color, DROP secondary_color, DROP bank_name, DROP iban, DROP bic, DROP account_holder, DROP invoice_prefix, DROP invoice_footer_text, DROP invoice_payment_terms, DROP default_payment_due_days, CHANGE name name VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE users DROP phone, DROP mobile, DROP position, DROP avatar_path, DROP locale, DROP timezone');
        $this->addSql('ALTER TABLE vehicles DROP series, DROP engine, DROP construction_date, DROP first_registration, DROP drive_type, DROP transmission_code, DROP emission_class, DROP ecu_manufacturer, DROP ecu_software_version, DROP api_source, DROP api_vehicle_id, DROP api_raw_data, CHANGE gearbox_type gearbox_type VARCHAR(50) DEFAULT NULL, CHANGE stage stage VARCHAR(50) DEFAULT NULL');
    }
}

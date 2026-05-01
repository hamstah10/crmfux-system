<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260425150752 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE appointments ADD type VARCHAR(30) NOT NULL, ADD updated_at DATETIME DEFAULT NULL, ADD lead_id BINARY(16) DEFAULT NULL, ADD order_id BINARY(16) DEFAULT NULL, ADD assigned_user_id BINARY(16) DEFAULT NULL');
        $this->addSql('ALTER TABLE appointments ADD CONSTRAINT FK_6A41727A55458D FOREIGN KEY (lead_id) REFERENCES leads (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE appointments ADD CONSTRAINT FK_6A41727A8D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE appointments ADD CONSTRAINT FK_6A41727AADF66B1A FOREIGN KEY (assigned_user_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_6A41727A55458D ON appointments (lead_id)');
        $this->addSql('CREATE INDEX IDX_6A41727A8D9F6D38 ON appointments (order_id)');
        $this->addSql('CREATE INDEX IDX_6A41727AADF66B1A ON appointments (assigned_user_id)');
        $this->addSql('ALTER TABLE communication_logs DROP FOREIGN KEY `FK_CF58BE88F675F31B`');
        $this->addSql('DROP INDEX IDX_CF58BE88F675F31B ON communication_logs');
        $this->addSql('ALTER TABLE communication_logs ADD status VARCHAR(20) NOT NULL, ADD sent_at DATETIME DEFAULT NULL, ADD vehicle_id BINARY(16) DEFAULT NULL, ADD quote_id BINARY(16) DEFAULT NULL, ADD order_id BINARY(16) DEFAULT NULL, CHANGE body message LONGTEXT NOT NULL, CHANGE author_id created_by_id BINARY(16) DEFAULT NULL');
        $this->addSql('ALTER TABLE communication_logs ADD CONSTRAINT FK_CF58BE88B03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE communication_logs ADD CONSTRAINT FK_CF58BE88545317D1 FOREIGN KEY (vehicle_id) REFERENCES vehicles (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE communication_logs ADD CONSTRAINT FK_CF58BE88DB805178 FOREIGN KEY (quote_id) REFERENCES quotes (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE communication_logs ADD CONSTRAINT FK_CF58BE888D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_CF58BE88B03A8386 ON communication_logs (created_by_id)');
        $this->addSql('CREATE INDEX IDX_CF58BE88545317D1 ON communication_logs (vehicle_id)');
        $this->addSql('CREATE INDEX IDX_CF58BE88DB805178 ON communication_logs (quote_id)');
        $this->addSql('CREATE INDEX IDX_CF58BE888D9F6D38 ON communication_logs (order_id)');
        $this->addSql('ALTER TABLE follow_ups ADD entity_type VARCHAR(50) DEFAULT NULL, ADD entity_id VARCHAR(100) DEFAULT NULL, ADD title VARCHAR(255) NOT NULL, ADD priority VARCHAR(20) DEFAULT NULL, ADD completed_at DATETIME DEFAULT NULL, CHANGE description description LONGTEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE leads ADD priority VARCHAR(20) DEFAULT NULL, ADD budget NUMERIC(10, 2) DEFAULT NULL, ADD preferred_contact_method VARCHAR(30) DEFAULT NULL, ADD lost_reason LONGTEXT DEFAULT NULL, ADD last_contact_at DATETIME DEFAULT NULL, ADD next_follow_up_at DATETIME DEFAULT NULL, ADD converted_at DATETIME DEFAULT NULL, ADD converted_customer_id BINARY(16) DEFAULT NULL, ADD converted_vehicle_id BINARY(16) DEFAULT NULL');
        $this->addSql('ALTER TABLE leads ADD CONSTRAINT FK_1790455211297FC3 FOREIGN KEY (converted_customer_id) REFERENCES customers (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE leads ADD CONSTRAINT FK_17904552E01BE687 FOREIGN KEY (converted_vehicle_id) REFERENCES vehicles (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_1790455211297FC3 ON leads (converted_customer_id)');
        $this->addSql('CREATE INDEX IDX_17904552E01BE687 ON leads (converted_vehicle_id)');
        $this->addSql('ALTER TABLE notes ADD is_internal TINYINT NOT NULL, ADD updated_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE orders ADD payment_status VARCHAR(30) NOT NULL, ADD total_net NUMERIC(10, 2) DEFAULT NULL, ADD total_gross NUMERIC(10, 2) DEFAULT NULL, ADD internal_notes LONGTEXT DEFAULT NULL, ADD customer_notes LONGTEXT DEFAULT NULL, ADD cancellation_reason LONGTEXT DEFAULT NULL, ADD scheduled_at DATETIME DEFAULT NULL, ADD completed_at DATETIME DEFAULT NULL, ADD cancelled_at DATETIME DEFAULT NULL, ADD assigned_user_id BINARY(16) DEFAULT NULL');
        $this->addSql('ALTER TABLE orders ADD CONSTRAINT FK_E52FFDEEADF66B1A FOREIGN KEY (assigned_user_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_E52FFDEEADF66B1A ON orders (assigned_user_id)');
        $this->addSql('ALTER TABLE vehicles ADD generation VARCHAR(100) DEFAULT NULL, ADD mileage INT DEFAULT NULL, ADD engine_displacement INT DEFAULT NULL, ADD gearbox_type VARCHAR(50) DEFAULT NULL, ADD ecu_type VARCHAR(50) DEFAULT NULL, ADD emission_standard VARCHAR(30) DEFAULT NULL, ADD tuned_hp INT DEFAULT NULL, ADD tuned_nm INT DEFAULT NULL, ADD stage VARCHAR(50) DEFAULT NULL, ADD service_type VARCHAR(100) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE appointments DROP FOREIGN KEY FK_6A41727A55458D');
        $this->addSql('ALTER TABLE appointments DROP FOREIGN KEY FK_6A41727A8D9F6D38');
        $this->addSql('ALTER TABLE appointments DROP FOREIGN KEY FK_6A41727AADF66B1A');
        $this->addSql('DROP INDEX IDX_6A41727A55458D ON appointments');
        $this->addSql('DROP INDEX IDX_6A41727A8D9F6D38 ON appointments');
        $this->addSql('DROP INDEX IDX_6A41727AADF66B1A ON appointments');
        $this->addSql('ALTER TABLE appointments DROP type, DROP updated_at, DROP lead_id, DROP order_id, DROP assigned_user_id');
        $this->addSql('ALTER TABLE communication_logs DROP FOREIGN KEY FK_CF58BE88B03A8386');
        $this->addSql('ALTER TABLE communication_logs DROP FOREIGN KEY FK_CF58BE88545317D1');
        $this->addSql('ALTER TABLE communication_logs DROP FOREIGN KEY FK_CF58BE88DB805178');
        $this->addSql('ALTER TABLE communication_logs DROP FOREIGN KEY FK_CF58BE888D9F6D38');
        $this->addSql('DROP INDEX IDX_CF58BE88B03A8386 ON communication_logs');
        $this->addSql('DROP INDEX IDX_CF58BE88545317D1 ON communication_logs');
        $this->addSql('DROP INDEX IDX_CF58BE88DB805178 ON communication_logs');
        $this->addSql('DROP INDEX IDX_CF58BE888D9F6D38 ON communication_logs');
        $this->addSql('ALTER TABLE communication_logs ADD author_id BINARY(16) DEFAULT NULL, DROP status, DROP sent_at, DROP created_by_id, DROP vehicle_id, DROP quote_id, DROP order_id, CHANGE message body LONGTEXT NOT NULL');
        $this->addSql('ALTER TABLE communication_logs ADD CONSTRAINT `FK_CF58BE88F675F31B` FOREIGN KEY (author_id) REFERENCES users (id) ON UPDATE NO ACTION ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_CF58BE88F675F31B ON communication_logs (author_id)');
        $this->addSql('ALTER TABLE follow_ups DROP entity_type, DROP entity_id, DROP title, DROP priority, DROP completed_at, CHANGE description description LONGTEXT NOT NULL');
        $this->addSql('ALTER TABLE leads DROP FOREIGN KEY FK_1790455211297FC3');
        $this->addSql('ALTER TABLE leads DROP FOREIGN KEY FK_17904552E01BE687');
        $this->addSql('DROP INDEX IDX_1790455211297FC3 ON leads');
        $this->addSql('DROP INDEX IDX_17904552E01BE687 ON leads');
        $this->addSql('ALTER TABLE leads DROP priority, DROP budget, DROP preferred_contact_method, DROP lost_reason, DROP last_contact_at, DROP next_follow_up_at, DROP converted_at, DROP converted_customer_id, DROP converted_vehicle_id');
        $this->addSql('ALTER TABLE notes DROP is_internal, DROP updated_at');
        $this->addSql('ALTER TABLE orders DROP FOREIGN KEY FK_E52FFDEEADF66B1A');
        $this->addSql('DROP INDEX IDX_E52FFDEEADF66B1A ON orders');
        $this->addSql('ALTER TABLE orders DROP payment_status, DROP total_net, DROP total_gross, DROP internal_notes, DROP customer_notes, DROP cancellation_reason, DROP scheduled_at, DROP completed_at, DROP cancelled_at, DROP assigned_user_id');
        $this->addSql('ALTER TABLE vehicles DROP generation, DROP mileage, DROP engine_displacement, DROP gearbox_type, DROP ecu_type, DROP emission_standard, DROP tuned_hp, DROP tuned_nm, DROP stage, DROP service_type');
    }
}

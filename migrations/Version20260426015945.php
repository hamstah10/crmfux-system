<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260426015945 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE widget_configs (id INT AUTO_INCREMENT NOT NULL, is_active TINYINT NOT NULL, name VARCHAR(150) DEFAULT NULL, title VARCHAR(255) NOT NULL, subtitle VARCHAR(255) DEFAULT NULL, button_text VARCHAR(100) NOT NULL, success_title VARCHAR(255) DEFAULT NULL, success_message LONGTEXT DEFAULT NULL, primary_color VARCHAR(20) DEFAULT NULL, secondary_color VARCHAR(20) DEFAULT NULL, background_color VARCHAR(20) DEFAULT NULL, text_color VARCHAR(20) DEFAULT NULL, logo_path VARCHAR(500) DEFAULT NULL, custom_css LONGTEXT DEFAULT NULL, layout_variant VARCHAR(30) NOT NULL, template_variant VARCHAR(30) NOT NULL, allowed_domains JSON DEFAULT NULL, collect_phone TINYINT NOT NULL, collect_email TINYINT NOT NULL, collect_vin TINYINT NOT NULL, collect_license_plate TINYINT NOT NULL, collect_mileage TINYINT NOT NULL, require_phone TINYINT NOT NULL, require_email TINYINT NOT NULL, require_privacy_consent TINYINT NOT NULL, privacy_text LONGTEXT DEFAULT NULL, privacy_url VARCHAR(500) DEFAULT NULL, redirect_url VARCHAR(500) DEFAULT NULL, tracking_enabled TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, INDEX IDX_4C467FF29033212A (tenant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE widget_submissions (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(30) NOT NULL, payload JSON NOT NULL, vehicle_selection JSON DEFAULT NULL, stage_selection JSON DEFAULT NULL, source_url VARCHAR(500) DEFAULT NULL, referrer_url VARCHAR(500) DEFAULT NULL, ip_address VARCHAR(45) DEFAULT NULL, user_agent VARCHAR(500) DEFAULT NULL, privacy_accepted TINYINT NOT NULL, privacy_accepted_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, tenant_id BINARY(16) NOT NULL, widget_config_id INT DEFAULT NULL, lead_id BINARY(16) DEFAULT NULL, INDEX IDX_17BE37B685E7B00 (widget_config_id), INDEX IDX_17BE37B55458D (lead_id), INDEX IDX_17BE37B9033212A (tenant_id), INDEX IDX_17BE37B7B00651C (status), INDEX IDX_17BE37B22FFD58C (ip_address), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE widget_configs ADD CONSTRAINT FK_4C467FF29033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE widget_submissions ADD CONSTRAINT FK_17BE37B9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE widget_submissions ADD CONSTRAINT FK_17BE37B685E7B00 FOREIGN KEY (widget_config_id) REFERENCES widget_configs (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE widget_submissions ADD CONSTRAINT FK_17BE37B55458D FOREIGN KEY (lead_id) REFERENCES leads (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE widget_configs DROP FOREIGN KEY FK_4C467FF29033212A');
        $this->addSql('ALTER TABLE widget_submissions DROP FOREIGN KEY FK_17BE37B9033212A');
        $this->addSql('ALTER TABLE widget_submissions DROP FOREIGN KEY FK_17BE37B685E7B00');
        $this->addSql('ALTER TABLE widget_submissions DROP FOREIGN KEY FK_17BE37B55458D');
        $this->addSql('DROP TABLE widget_configs');
        $this->addSql('DROP TABLE widget_submissions');
    }
}

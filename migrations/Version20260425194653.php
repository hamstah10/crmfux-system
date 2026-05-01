<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260425194653 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE api_vehicle_references (id INT AUTO_INCREMENT NOT NULL, external_type_id VARCHAR(100) DEFAULT NULL, external_brand_id VARCHAR(100) DEFAULT NULL, external_series_id VARCHAR(100) DEFAULT NULL, external_model_id VARCHAR(100) DEFAULT NULL, external_engine_id VARCHAR(100) DEFAULT NULL, source VARCHAR(50) NOT NULL, context_key VARCHAR(120) DEFAULT NULL, pool_key VARCHAR(120) DEFAULT NULL, raw_data JSON DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, vehicle_id BINARY(16) DEFAULT NULL, lead_id BINARY(16) DEFAULT NULL, quote_id BINARY(16) DEFAULT NULL, INDEX IDX_62E72FA8545317D1 (vehicle_id), INDEX IDX_62E72FA855458D (lead_id), INDEX IDX_62E72FA8DB805178 (quote_id), INDEX IDX_62E72FA89033212A (tenant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE number_ranges (id INT AUTO_INCREMENT NOT NULL, prefix VARCHAR(20) NOT NULL, year INT NOT NULL, next_number INT NOT NULL, padding INT NOT NULL, tenant_id BINARY(16) NOT NULL, INDEX IDX_8199B2649033212A (tenant_id), UNIQUE INDEX UNIQ_8199B2649033212A93B1868EBB827337 (tenant_id, prefix, year), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE service_types (id INT AUTO_INCREMENT NOT NULL, service_key VARCHAR(80) NOT NULL, name VARCHAR(120) NOT NULL, description LONGTEXT DEFAULT NULL, is_active TINYINT NOT NULL, sort_order INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) DEFAULT NULL, INDEX IDX_F04264D79033212A (tenant_id), UNIQUE INDEX UNIQ_F04264D79033212AA8C0D8DE (tenant_id, service_key), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE stage_selections (id INT AUTO_INCREMENT NOT NULL, external_stage_id VARCHAR(100) DEFAULT NULL, stage_name VARCHAR(150) NOT NULL, stage_key VARCHAR(80) DEFAULT NULL, stock_hp INT DEFAULT NULL, stock_nm INT DEFAULT NULL, tuned_hp INT DEFAULT NULL, tuned_nm INT DEFAULT NULL, power_gain_hp INT DEFAULT NULL, torque_gain_nm INT DEFAULT NULL, price_net NUMERIC(10, 2) DEFAULT NULL, price_gross NUMERIC(10, 2) DEFAULT NULL, currency VARCHAR(3) NOT NULL, raw_data JSON DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, lead_id BINARY(16) DEFAULT NULL, vehicle_id BINARY(16) DEFAULT NULL, quote_id BINARY(16) DEFAULT NULL, INDEX IDX_4F7536D455458D (lead_id), INDEX IDX_4F7536D4545317D1 (vehicle_id), INDEX IDX_4F7536D4DB805178 (quote_id), INDEX IDX_4F7536D49033212A (tenant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE vehicle_api_cache (id INT AUTO_INCREMENT NOT NULL, cache_key VARCHAR(255) NOT NULL, endpoint VARCHAR(180) NOT NULL, params_hash VARCHAR(64) NOT NULL, response_json JSON NOT NULL, expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) DEFAULT NULL, INDEX IDX_926D7A659033212A (tenant_id), INDEX IDX_926D7A65763247D7 (cache_key), INDEX IDX_926D7A65F9D83E2 (expires_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE vehicle_api_connections (id INT AUTO_INCREMENT NOT NULL, base_url VARCHAR(255) NOT NULL, api_token_encrypted LONGTEXT DEFAULT NULL, token_id VARCHAR(120) DEFAULT NULL, context_key VARCHAR(120) DEFAULT NULL, pool_key VARCHAR(120) DEFAULT NULL, status VARCHAR(30) NOT NULL, last_success_at DATETIME DEFAULT NULL, last_error_at DATETIME DEFAULT NULL, last_error_message LONGTEXT DEFAULT NULL, is_active TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) NOT NULL, UNIQUE INDEX UNIQ_F14E33C79033212A (tenant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE api_vehicle_references ADD CONSTRAINT FK_62E72FA89033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE api_vehicle_references ADD CONSTRAINT FK_62E72FA8545317D1 FOREIGN KEY (vehicle_id) REFERENCES vehicles (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE api_vehicle_references ADD CONSTRAINT FK_62E72FA855458D FOREIGN KEY (lead_id) REFERENCES leads (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE api_vehicle_references ADD CONSTRAINT FK_62E72FA8DB805178 FOREIGN KEY (quote_id) REFERENCES quotes (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE number_ranges ADD CONSTRAINT FK_8199B2649033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE service_types ADD CONSTRAINT FK_F04264D79033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE stage_selections ADD CONSTRAINT FK_4F7536D49033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE stage_selections ADD CONSTRAINT FK_4F7536D455458D FOREIGN KEY (lead_id) REFERENCES leads (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE stage_selections ADD CONSTRAINT FK_4F7536D4545317D1 FOREIGN KEY (vehicle_id) REFERENCES vehicles (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE stage_selections ADD CONSTRAINT FK_4F7536D4DB805178 FOREIGN KEY (quote_id) REFERENCES quotes (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE vehicle_api_cache ADD CONSTRAINT FK_926D7A659033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE vehicle_api_connections ADD CONSTRAINT FK_F14E33C79033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE leads ADD vehicle_engine VARCHAR(120) DEFAULT NULL, ADD stock_hp INT DEFAULT NULL, ADD stock_nm INT DEFAULT NULL, ADD tuned_hp INT DEFAULT NULL, ADD tuned_nm INT DEFAULT NULL, ADD api_vehicle_id VARCHAR(100) DEFAULT NULL, ADD api_raw_data JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE api_vehicle_references DROP FOREIGN KEY FK_62E72FA89033212A');
        $this->addSql('ALTER TABLE api_vehicle_references DROP FOREIGN KEY FK_62E72FA8545317D1');
        $this->addSql('ALTER TABLE api_vehicle_references DROP FOREIGN KEY FK_62E72FA855458D');
        $this->addSql('ALTER TABLE api_vehicle_references DROP FOREIGN KEY FK_62E72FA8DB805178');
        $this->addSql('ALTER TABLE number_ranges DROP FOREIGN KEY FK_8199B2649033212A');
        $this->addSql('ALTER TABLE service_types DROP FOREIGN KEY FK_F04264D79033212A');
        $this->addSql('ALTER TABLE stage_selections DROP FOREIGN KEY FK_4F7536D49033212A');
        $this->addSql('ALTER TABLE stage_selections DROP FOREIGN KEY FK_4F7536D455458D');
        $this->addSql('ALTER TABLE stage_selections DROP FOREIGN KEY FK_4F7536D4545317D1');
        $this->addSql('ALTER TABLE stage_selections DROP FOREIGN KEY FK_4F7536D4DB805178');
        $this->addSql('ALTER TABLE vehicle_api_cache DROP FOREIGN KEY FK_926D7A659033212A');
        $this->addSql('ALTER TABLE vehicle_api_connections DROP FOREIGN KEY FK_F14E33C79033212A');
        $this->addSql('DROP TABLE api_vehicle_references');
        $this->addSql('DROP TABLE number_ranges');
        $this->addSql('DROP TABLE service_types');
        $this->addSql('DROP TABLE stage_selections');
        $this->addSql('DROP TABLE vehicle_api_cache');
        $this->addSql('DROP TABLE vehicle_api_connections');
        $this->addSql('ALTER TABLE leads DROP vehicle_engine, DROP stock_hp, DROP stock_nm, DROP tuned_hp, DROP tuned_nm, DROP api_vehicle_id, DROP api_raw_data');
    }
}

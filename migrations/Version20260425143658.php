<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260425143658 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE activity_logs (id INT AUTO_INCREMENT NOT NULL, action VARCHAR(100) NOT NULL, entity_type VARCHAR(100) DEFAULT NULL, entity_id VARCHAR(100) DEFAULT NULL, context JSON DEFAULT NULL, ip_address VARCHAR(45) DEFAULT NULL, created_at DATETIME NOT NULL, tenant_id BINARY(16) DEFAULT NULL, user_id BINARY(16) DEFAULT NULL, INDEX IDX_F34B1DCE9033212A (tenant_id), INDEX IDX_F34B1DCEA76ED395 (user_id), INDEX IDX_F34B1DCE9033212A8B8E8428 (tenant_id, created_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE modules (id INT AUTO_INCREMENT NOT NULL, `key` VARCHAR(100) NOT NULL, name VARCHAR(150) NOT NULL, description LONGTEXT DEFAULT NULL, is_core_module TINYINT NOT NULL, is_active TINYINT NOT NULL, UNIQUE INDEX UNIQ_2EB743D78A90ABA9 (`key`), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE subscription_plans (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, description LONGTEXT DEFAULT NULL, price_monthly NUMERIC(10, 2) NOT NULL, price_yearly NUMERIC(10, 2) DEFAULT NULL, included_modules JSON NOT NULL, is_active TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tenant_modules (id INT AUTO_INCREMENT NOT NULL, is_enabled TINYINT NOT NULL, enabled_at DATETIME NOT NULL, tenant_id BINARY(16) NOT NULL, module_id INT NOT NULL, INDEX IDX_3C2101E39033212A (tenant_id), INDEX IDX_3C2101E3AFC2B591 (module_id), UNIQUE INDEX UNIQ_3C2101E39033212AAFC2B591 (tenant_id, module_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tenant_subscriptions (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, start_date DATE NOT NULL, end_date DATE DEFAULT NULL, created_at DATETIME NOT NULL, tenant_id BINARY(16) NOT NULL, plan_id INT NOT NULL, INDEX IDX_3E260DF59033212A (tenant_id), INDEX IDX_3E260DF5E899029B (plan_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tenants (id BINARY(16) NOT NULL, name VARCHAR(100) NOT NULL, slug VARCHAR(100) NOT NULL, email VARCHAR(255) DEFAULT NULL, phone VARCHAR(50) DEFAULT NULL, website VARCHAR(255) DEFAULT NULL, is_active TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_B8FC96BB989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE users (id BINARY(16) NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, first_name VARCHAR(100) DEFAULT NULL, last_name VARCHAR(100) DEFAULT NULL, is_active TINYINT NOT NULL, last_login_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, tenant_id BINARY(16) DEFAULT NULL, UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email), INDEX IDX_1483A5E99033212A (tenant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE activity_logs ADD CONSTRAINT FK_F34B1DCE9033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE activity_logs ADD CONSTRAINT FK_F34B1DCEA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE tenant_modules ADD CONSTRAINT FK_3C2101E39033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tenant_modules ADD CONSTRAINT FK_3C2101E3AFC2B591 FOREIGN KEY (module_id) REFERENCES modules (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tenant_subscriptions ADD CONSTRAINT FK_3E260DF59033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tenant_subscriptions ADD CONSTRAINT FK_3E260DF5E899029B FOREIGN KEY (plan_id) REFERENCES subscription_plans (id)');
        $this->addSql('ALTER TABLE users ADD CONSTRAINT FK_1483A5E99033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE activity_logs DROP FOREIGN KEY FK_F34B1DCE9033212A');
        $this->addSql('ALTER TABLE activity_logs DROP FOREIGN KEY FK_F34B1DCEA76ED395');
        $this->addSql('ALTER TABLE tenant_modules DROP FOREIGN KEY FK_3C2101E39033212A');
        $this->addSql('ALTER TABLE tenant_modules DROP FOREIGN KEY FK_3C2101E3AFC2B591');
        $this->addSql('ALTER TABLE tenant_subscriptions DROP FOREIGN KEY FK_3E260DF59033212A');
        $this->addSql('ALTER TABLE tenant_subscriptions DROP FOREIGN KEY FK_3E260DF5E899029B');
        $this->addSql('ALTER TABLE users DROP FOREIGN KEY FK_1483A5E99033212A');
        $this->addSql('DROP TABLE activity_logs');
        $this->addSql('DROP TABLE modules');
        $this->addSql('DROP TABLE subscription_plans');
        $this->addSql('DROP TABLE tenant_modules');
        $this->addSql('DROP TABLE tenant_subscriptions');
        $this->addSql('DROP TABLE tenants');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE messenger_messages');
    }
}

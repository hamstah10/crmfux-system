<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260426070000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 8.5 catalog module entities and relations';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE IF NOT EXISTS catalog_categories (
            id INT AUTO_INCREMENT NOT NULL,
            tenant_id BINARY(16) NOT NULL,
            parent_id INT DEFAULT NULL,
            name VARCHAR(150) NOT NULL,
            slug VARCHAR(200) NOT NULL,
            description LONGTEXT DEFAULT NULL,
            image VARCHAR(500) DEFAULT NULL,
            icon VARCHAR(100) DEFAULT NULL,
            is_active TINYINT(1) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            INDEX IDX_CATALOG_CATEGORY_TENANT (tenant_id),
            INDEX IDX_CATALOG_CATEGORY_PARENT (parent_id),
            UNIQUE INDEX uniq_catalog_category_tenant_slug (tenant_id, slug),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("CREATE TABLE IF NOT EXISTS catalog_tags (
            id INT AUTO_INCREMENT NOT NULL,
            tenant_id BINARY(16) NOT NULL,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(150) NOT NULL,
            color VARCHAR(50) DEFAULT NULL,
            is_active TINYINT(1) NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            INDEX IDX_CATALOG_TAG_TENANT (tenant_id),
            UNIQUE INDEX uniq_catalog_tag_tenant_slug (tenant_id, slug),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("CREATE TABLE IF NOT EXISTS catalog_items (
            id INT AUTO_INCREMENT NOT NULL,
            tenant_id BINARY(16) NOT NULL,
            category_id INT DEFAULT NULL,
            created_by_id BINARY(16) DEFAULT NULL,
            item_number VARCHAR(30) NOT NULL,
            sku VARCHAR(100) DEFAULT NULL,
            type VARCHAR(30) NOT NULL,
            name VARCHAR(255) NOT NULL,
            slug VARCHAR(255) DEFAULT NULL,
            short_description LONGTEXT DEFAULT NULL,
            description LONGTEXT DEFAULT NULL,
            tags_json JSON DEFAULT NULL,
            status VARCHAR(30) NOT NULL,
            visibility VARCHAR(30) NOT NULL,
            purchase_price_net NUMERIC(10, 2) DEFAULT NULL,
            regular_price_net NUMERIC(10, 2) NOT NULL,
            sale_price_net NUMERIC(10, 2) DEFAULT NULL,
            tax_rate NUMERIC(5, 2) NOT NULL,
            currency VARCHAR(5) NOT NULL,
            unit VARCHAR(30) NOT NULL,
            duration_minutes INT DEFAULT NULL,
            is_featured TINYINT(1) NOT NULL,
            is_bookable TINYINT(1) NOT NULL,
            is_recurring TINYINT(1) NOT NULL,
            is_digital TINYINT(1) NOT NULL,
            requires_vehicle TINYINT(1) NOT NULL,
            requires_appointment TINYINT(1) NOT NULL,
            stock_tracking_enabled TINYINT(1) NOT NULL,
            stock_quantity INT DEFAULT NULL,
            low_stock_threshold INT DEFAULT NULL,
            main_image VARCHAR(500) DEFAULT NULL,
            gallery JSON DEFAULT NULL,
            videos JSON DEFAULT NULL,
            documents JSON DEFAULT NULL,
            manufacturer VARCHAR(120) DEFAULT NULL,
            brand VARCHAR(120) DEFAULT NULL,
            supplier VARCHAR(120) DEFAULT NULL,
            supplier_sku VARCHAR(100) DEFAULT NULL,
            service_key VARCHAR(100) DEFAULT NULL,
            stage_key VARCHAR(100) DEFAULT NULL,
            compatible_fuel_types JSON DEFAULT NULL,
            compatible_vehicle_types JSON DEFAULT NULL,
            internal_notes LONGTEXT DEFAULT NULL,
            customer_notes LONGTEXT DEFAULT NULL,
            meta_title VARCHAR(255) DEFAULT NULL,
            meta_description LONGTEXT DEFAULT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            INDEX IDX_CATALOG_ITEM_TENANT (tenant_id),
            INDEX IDX_CATALOG_ITEM_CATEGORY (category_id),
            INDEX IDX_CATALOG_ITEM_CREATED_BY (created_by_id),
            INDEX IDX_CATALOG_ITEM_TENANT_STATUS (tenant_id, status),
            INDEX IDX_CATALOG_ITEM_TENANT_TYPE (tenant_id, type),
            UNIQUE INDEX uniq_catalog_item_tenant_slug (tenant_id, slug),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("CREATE TABLE IF NOT EXISTS catalog_item_tags (
            catalog_item_id INT NOT NULL,
            catalog_tag_id INT NOT NULL,
            INDEX IDX_CATALOG_ITEM_TAGS_ITEM (catalog_item_id),
            INDEX IDX_CATALOG_ITEM_TAGS_TAG (catalog_tag_id),
            PRIMARY KEY(catalog_item_id, catalog_tag_id)
        ) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("CREATE TABLE IF NOT EXISTS catalog_media (
            id INT AUTO_INCREMENT NOT NULL,
            tenant_id BINARY(16) NOT NULL,
            catalog_item_id INT DEFAULT NULL,
            category_id INT DEFAULT NULL,
            type VARCHAR(30) NOT NULL,
            title VARCHAR(255) DEFAULT NULL,
            description LONGTEXT DEFAULT NULL,
            original_filename VARCHAR(255) NOT NULL,
            stored_filename VARCHAR(255) NOT NULL,
            storage_path VARCHAR(500) NOT NULL,
            public_url VARCHAR(500) DEFAULT NULL,
            mime_type VARCHAR(100) DEFAULT NULL,
            file_size INT DEFAULT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_primary TINYINT(1) NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            INDEX IDX_CATALOG_MEDIA_TENANT (tenant_id),
            INDEX IDX_CATALOG_MEDIA_ITEM (catalog_item_id),
            INDEX IDX_CATALOG_MEDIA_CATEGORY (category_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("CREATE TABLE IF NOT EXISTS catalog_price_history (
            id INT AUTO_INCREMENT NOT NULL,
            tenant_id BINARY(16) NOT NULL,
            catalog_item_id INT NOT NULL,
            old_purchase_price_net NUMERIC(10, 2) DEFAULT NULL,
            new_purchase_price_net NUMERIC(10, 2) DEFAULT NULL,
            old_regular_price_net NUMERIC(10, 2) DEFAULT NULL,
            new_regular_price_net NUMERIC(10, 2) DEFAULT NULL,
            old_sale_price_net NUMERIC(10, 2) DEFAULT NULL,
            new_sale_price_net NUMERIC(10, 2) DEFAULT NULL,
            changed_by_id BINARY(16) DEFAULT NULL,
            changed_at DATETIME NOT NULL,
            reason LONGTEXT DEFAULT NULL,
            INDEX IDX_CATALOG_PRICE_HISTORY_TENANT (tenant_id),
            INDEX IDX_CATALOG_PRICE_HISTORY_ITEM (catalog_item_id),
            INDEX IDX_CATALOG_PRICE_HISTORY_USER (changed_by_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("CREATE TABLE IF NOT EXISTS catalog_bundle_items (
            id INT AUTO_INCREMENT NOT NULL,
            tenant_id BINARY(16) NOT NULL,
            bundle_id INT NOT NULL,
            item_id INT NOT NULL,
            quantity NUMERIC(10, 2) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_optional TINYINT(1) NOT NULL,
            price_override_net NUMERIC(10, 2) DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            INDEX IDX_CATALOG_BUNDLE_TENANT (tenant_id),
            INDEX IDX_CATALOG_BUNDLE_BUNDLE (bundle_id),
            INDEX IDX_CATALOG_BUNDLE_ITEM (item_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("CREATE TABLE IF NOT EXISTS catalog_relations (
            id INT AUTO_INCREMENT NOT NULL,
            tenant_id BINARY(16) NOT NULL,
            source_item_id INT NOT NULL,
            target_item_id INT NOT NULL,
            relation_type VARCHAR(30) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            INDEX IDX_CATALOG_RELATION_TENANT (tenant_id),
            INDEX IDX_CATALOG_RELATION_SOURCE (source_item_id),
            INDEX IDX_CATALOG_RELATION_TARGET (target_item_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql("CREATE TABLE IF NOT EXISTS catalog_vehicle_rules (
            id INT AUTO_INCREMENT NOT NULL,
            tenant_id BINARY(16) NOT NULL,
            catalog_item_id INT NOT NULL,
            rule_type VARCHAR(30) NOT NULL,
            vehicle_type VARCHAR(50) DEFAULT NULL,
            brand VARCHAR(120) DEFAULT NULL,
            model VARCHAR(120) DEFAULT NULL,
            fuel_type VARCHAR(50) DEFAULT NULL,
            gearbox_type VARCHAR(50) DEFAULT NULL,
            stage VARCHAR(50) DEFAULT NULL,
            min_hp INT DEFAULT NULL,
            max_hp INT DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            INDEX IDX_CATALOG_VEHICLE_RULE_TENANT (tenant_id),
            INDEX IDX_CATALOG_VEHICLE_RULE_ITEM (catalog_item_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4");

        $this->addSql('ALTER TABLE catalog_categories ADD CONSTRAINT FK_CATALOG_CATEGORY_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_categories ADD CONSTRAINT FK_CATALOG_CATEGORY_PARENT FOREIGN KEY (parent_id) REFERENCES catalog_categories (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE catalog_tags ADD CONSTRAINT FK_CATALOG_TAG_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_items ADD CONSTRAINT FK_CATALOG_ITEM_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_items ADD CONSTRAINT FK_CATALOG_ITEM_CATEGORY FOREIGN KEY (category_id) REFERENCES catalog_categories (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE catalog_items ADD CONSTRAINT FK_CATALOG_ITEM_CREATED_BY FOREIGN KEY (created_by_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE catalog_item_tags ADD CONSTRAINT FK_CATALOG_ITEM_TAGS_ITEM FOREIGN KEY (catalog_item_id) REFERENCES catalog_items (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_item_tags ADD CONSTRAINT FK_CATALOG_ITEM_TAGS_TAG FOREIGN KEY (catalog_tag_id) REFERENCES catalog_tags (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_media ADD CONSTRAINT FK_CATALOG_MEDIA_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_media ADD CONSTRAINT FK_CATALOG_MEDIA_ITEM FOREIGN KEY (catalog_item_id) REFERENCES catalog_items (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_media ADD CONSTRAINT FK_CATALOG_MEDIA_CATEGORY FOREIGN KEY (category_id) REFERENCES catalog_categories (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE catalog_price_history ADD CONSTRAINT FK_CATALOG_PRICE_HISTORY_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_price_history ADD CONSTRAINT FK_CATALOG_PRICE_HISTORY_ITEM FOREIGN KEY (catalog_item_id) REFERENCES catalog_items (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_price_history ADD CONSTRAINT FK_CATALOG_PRICE_HISTORY_USER FOREIGN KEY (changed_by_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE catalog_bundle_items ADD CONSTRAINT FK_CATALOG_BUNDLE_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_bundle_items ADD CONSTRAINT FK_CATALOG_BUNDLE_BUNDLE FOREIGN KEY (bundle_id) REFERENCES catalog_items (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_bundle_items ADD CONSTRAINT FK_CATALOG_BUNDLE_ITEM FOREIGN KEY (item_id) REFERENCES catalog_items (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_relations ADD CONSTRAINT FK_CATALOG_RELATION_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_relations ADD CONSTRAINT FK_CATALOG_RELATION_SOURCE FOREIGN KEY (source_item_id) REFERENCES catalog_items (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_relations ADD CONSTRAINT FK_CATALOG_RELATION_TARGET FOREIGN KEY (target_item_id) REFERENCES catalog_items (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_vehicle_rules ADD CONSTRAINT FK_CATALOG_VEHICLE_RULE_TENANT FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE catalog_vehicle_rules ADD CONSTRAINT FK_CATALOG_VEHICLE_RULE_ITEM FOREIGN KEY (catalog_item_id) REFERENCES catalog_items (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE catalog_vehicle_rules DROP FOREIGN KEY FK_CATALOG_VEHICLE_RULE_ITEM');
        $this->addSql('ALTER TABLE catalog_vehicle_rules DROP FOREIGN KEY FK_CATALOG_VEHICLE_RULE_TENANT');
        $this->addSql('ALTER TABLE catalog_relations DROP FOREIGN KEY FK_CATALOG_RELATION_SOURCE');
        $this->addSql('ALTER TABLE catalog_relations DROP FOREIGN KEY FK_CATALOG_RELATION_TARGET');
        $this->addSql('ALTER TABLE catalog_relations DROP FOREIGN KEY FK_CATALOG_RELATION_TENANT');
        $this->addSql('ALTER TABLE catalog_bundle_items DROP FOREIGN KEY FK_CATALOG_BUNDLE_BUNDLE');
        $this->addSql('ALTER TABLE catalog_bundle_items DROP FOREIGN KEY FK_CATALOG_BUNDLE_ITEM');
        $this->addSql('ALTER TABLE catalog_bundle_items DROP FOREIGN KEY FK_CATALOG_BUNDLE_TENANT');
        $this->addSql('ALTER TABLE catalog_price_history DROP FOREIGN KEY FK_CATALOG_PRICE_HISTORY_ITEM');
        $this->addSql('ALTER TABLE catalog_price_history DROP FOREIGN KEY FK_CATALOG_PRICE_HISTORY_TENANT');
        $this->addSql('ALTER TABLE catalog_price_history DROP FOREIGN KEY FK_CATALOG_PRICE_HISTORY_USER');
        $this->addSql('ALTER TABLE catalog_media DROP FOREIGN KEY FK_CATALOG_MEDIA_CATEGORY');
        $this->addSql('ALTER TABLE catalog_media DROP FOREIGN KEY FK_CATALOG_MEDIA_ITEM');
        $this->addSql('ALTER TABLE catalog_media DROP FOREIGN KEY FK_CATALOG_MEDIA_TENANT');
        $this->addSql('ALTER TABLE catalog_item_tags DROP FOREIGN KEY FK_CATALOG_ITEM_TAGS_ITEM');
        $this->addSql('ALTER TABLE catalog_item_tags DROP FOREIGN KEY FK_CATALOG_ITEM_TAGS_TAG');
        $this->addSql('ALTER TABLE catalog_items DROP FOREIGN KEY FK_CATALOG_ITEM_CATEGORY');
        $this->addSql('ALTER TABLE catalog_items DROP FOREIGN KEY FK_CATALOG_ITEM_CREATED_BY');
        $this->addSql('ALTER TABLE catalog_items DROP FOREIGN KEY FK_CATALOG_ITEM_TENANT');
        $this->addSql('ALTER TABLE catalog_tags DROP FOREIGN KEY FK_CATALOG_TAG_TENANT');
        $this->addSql('ALTER TABLE catalog_categories DROP FOREIGN KEY FK_CATALOG_CATEGORY_PARENT');
        $this->addSql('ALTER TABLE catalog_categories DROP FOREIGN KEY FK_CATALOG_CATEGORY_TENANT');

        $this->addSql('DROP TABLE IF EXISTS catalog_vehicle_rules');
        $this->addSql('DROP TABLE IF EXISTS catalog_relations');
        $this->addSql('DROP TABLE IF EXISTS catalog_bundle_items');
        $this->addSql('DROP TABLE IF EXISTS catalog_price_history');
        $this->addSql('DROP TABLE IF EXISTS catalog_media');
        $this->addSql('DROP TABLE IF EXISTS catalog_item_tags');
        $this->addSql('DROP TABLE IF EXISTS catalog_items');
        $this->addSql('DROP TABLE IF EXISTS catalog_tags');
        $this->addSql('DROP TABLE IF EXISTS catalog_categories');
    }
}

<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260426043306 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE catalog_bundle_items RENAME INDEX idx_catalog_bundle_tenant TO IDX_4B3966289033212A');
        $this->addSql('ALTER TABLE catalog_bundle_items RENAME INDEX idx_catalog_bundle_bundle TO IDX_4B396628F1FAD9D3');
        $this->addSql('ALTER TABLE catalog_bundle_items RENAME INDEX idx_catalog_bundle_item TO IDX_4B396628126F525E');
        $this->addSql('ALTER TABLE catalog_categories RENAME INDEX idx_catalog_category_tenant TO IDX_8FD9B4B39033212A');
        $this->addSql('ALTER TABLE catalog_categories RENAME INDEX idx_catalog_category_parent TO IDX_8FD9B4B3727ACA70');
        $this->addSql('ALTER TABLE catalog_items RENAME INDEX idx_catalog_item_tenant TO IDX_580D88F49033212A');
        $this->addSql('ALTER TABLE catalog_items RENAME INDEX idx_catalog_item_category TO IDX_580D88F412469DE2');
        $this->addSql('ALTER TABLE catalog_items RENAME INDEX idx_catalog_item_created_by TO IDX_580D88F4B03A8386');
        $this->addSql('ALTER TABLE catalog_items RENAME INDEX idx_catalog_item_tenant_status TO IDX_580D88F49033212A7B00651C');
        $this->addSql('ALTER TABLE catalog_items RENAME INDEX idx_catalog_item_tenant_type TO IDX_580D88F49033212A8CDE5729');
        $this->addSql('ALTER TABLE catalog_item_tags RENAME INDEX idx_catalog_item_tags_item TO IDX_5DB13A601DDDAF72');
        $this->addSql('ALTER TABLE catalog_item_tags RENAME INDEX idx_catalog_item_tags_tag TO IDX_5DB13A608D67B58');
        $this->addSql('ALTER TABLE catalog_media RENAME INDEX idx_catalog_media_tenant TO IDX_D33FC0B59033212A');
        $this->addSql('ALTER TABLE catalog_media RENAME INDEX idx_catalog_media_item TO IDX_D33FC0B51DDDAF72');
        $this->addSql('ALTER TABLE catalog_media RENAME INDEX idx_catalog_media_category TO IDX_D33FC0B512469DE2');
        $this->addSql('ALTER TABLE catalog_price_history RENAME INDEX idx_catalog_price_history_tenant TO IDX_3071289A9033212A');
        $this->addSql('ALTER TABLE catalog_price_history RENAME INDEX idx_catalog_price_history_item TO IDX_3071289A1DDDAF72');
        $this->addSql('ALTER TABLE catalog_price_history RENAME INDEX idx_catalog_price_history_user TO IDX_3071289A828AD0A0');
        $this->addSql('ALTER TABLE catalog_relations RENAME INDEX idx_catalog_relation_tenant TO IDX_EE5155C59033212A');
        $this->addSql('ALTER TABLE catalog_relations RENAME INDEX idx_catalog_relation_source TO IDX_EE5155C55BB0EA36');
        $this->addSql('ALTER TABLE catalog_relations RENAME INDEX idx_catalog_relation_target TO IDX_EE5155C5D907EB35');
        $this->addSql('ALTER TABLE catalog_tags RENAME INDEX idx_catalog_tag_tenant TO IDX_1A0924509033212A');
        $this->addSql('ALTER TABLE catalog_vehicle_rules RENAME INDEX idx_catalog_vehicle_rule_tenant TO IDX_97D8895D9033212A');
        $this->addSql('ALTER TABLE catalog_vehicle_rules RENAME INDEX idx_catalog_vehicle_rule_item TO IDX_97D8895D1DDDAF72');
        $this->addSql('ALTER TABLE invoice_items ADD sku VARCHAR(100) DEFAULT NULL, ADD purchase_price_net NUMERIC(10, 2) DEFAULT NULL, ADD catalog_item_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE invoice_items ADD CONSTRAINT FK_DCC4B9F81DDDAF72 FOREIGN KEY (catalog_item_id) REFERENCES catalog_items (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_DCC4B9F81DDDAF72 ON invoice_items (catalog_item_id)');
        $this->addSql('ALTER TABLE quote_items ADD sku VARCHAR(100) DEFAULT NULL, ADD purchase_price_net NUMERIC(10, 2) DEFAULT NULL, ADD margin_net NUMERIC(10, 2) DEFAULT NULL, ADD margin_percent NUMERIC(5, 2) DEFAULT NULL, ADD catalog_item_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE quote_items ADD CONSTRAINT FK_ECE1642C1DDDAF72 FOREIGN KEY (catalog_item_id) REFERENCES catalog_items (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_ECE1642C1DDDAF72 ON quote_items (catalog_item_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE catalog_bundle_items RENAME INDEX idx_4b396628f1fad9d3 TO IDX_CATALOG_BUNDLE_BUNDLE');
        $this->addSql('ALTER TABLE catalog_bundle_items RENAME INDEX idx_4b396628126f525e TO IDX_CATALOG_BUNDLE_ITEM');
        $this->addSql('ALTER TABLE catalog_bundle_items RENAME INDEX idx_4b3966289033212a TO IDX_CATALOG_BUNDLE_TENANT');
        $this->addSql('ALTER TABLE catalog_categories RENAME INDEX idx_8fd9b4b3727aca70 TO IDX_CATALOG_CATEGORY_PARENT');
        $this->addSql('ALTER TABLE catalog_categories RENAME INDEX idx_8fd9b4b39033212a TO IDX_CATALOG_CATEGORY_TENANT');
        $this->addSql('ALTER TABLE catalog_item_tags RENAME INDEX idx_5db13a601dddaf72 TO IDX_CATALOG_ITEM_TAGS_ITEM');
        $this->addSql('ALTER TABLE catalog_item_tags RENAME INDEX idx_5db13a608d67b58 TO IDX_CATALOG_ITEM_TAGS_TAG');
        $this->addSql('ALTER TABLE catalog_items RENAME INDEX idx_580d88f412469de2 TO IDX_CATALOG_ITEM_CATEGORY');
        $this->addSql('ALTER TABLE catalog_items RENAME INDEX idx_580d88f4b03a8386 TO IDX_CATALOG_ITEM_CREATED_BY');
        $this->addSql('ALTER TABLE catalog_items RENAME INDEX idx_580d88f49033212a TO IDX_CATALOG_ITEM_TENANT');
        $this->addSql('ALTER TABLE catalog_items RENAME INDEX idx_580d88f49033212a7b00651c TO IDX_CATALOG_ITEM_TENANT_STATUS');
        $this->addSql('ALTER TABLE catalog_items RENAME INDEX idx_580d88f49033212a8cde5729 TO IDX_CATALOG_ITEM_TENANT_TYPE');
        $this->addSql('ALTER TABLE catalog_media RENAME INDEX idx_d33fc0b512469de2 TO IDX_CATALOG_MEDIA_CATEGORY');
        $this->addSql('ALTER TABLE catalog_media RENAME INDEX idx_d33fc0b51dddaf72 TO IDX_CATALOG_MEDIA_ITEM');
        $this->addSql('ALTER TABLE catalog_media RENAME INDEX idx_d33fc0b59033212a TO IDX_CATALOG_MEDIA_TENANT');
        $this->addSql('ALTER TABLE catalog_price_history RENAME INDEX idx_3071289a1dddaf72 TO IDX_CATALOG_PRICE_HISTORY_ITEM');
        $this->addSql('ALTER TABLE catalog_price_history RENAME INDEX idx_3071289a9033212a TO IDX_CATALOG_PRICE_HISTORY_TENANT');
        $this->addSql('ALTER TABLE catalog_price_history RENAME INDEX idx_3071289a828ad0a0 TO IDX_CATALOG_PRICE_HISTORY_USER');
        $this->addSql('ALTER TABLE catalog_relations RENAME INDEX idx_ee5155c55bb0ea36 TO IDX_CATALOG_RELATION_SOURCE');
        $this->addSql('ALTER TABLE catalog_relations RENAME INDEX idx_ee5155c5d907eb35 TO IDX_CATALOG_RELATION_TARGET');
        $this->addSql('ALTER TABLE catalog_relations RENAME INDEX idx_ee5155c59033212a TO IDX_CATALOG_RELATION_TENANT');
        $this->addSql('ALTER TABLE catalog_tags RENAME INDEX idx_1a0924509033212a TO IDX_CATALOG_TAG_TENANT');
        $this->addSql('ALTER TABLE catalog_vehicle_rules RENAME INDEX idx_97d8895d1dddaf72 TO IDX_CATALOG_VEHICLE_RULE_ITEM');
        $this->addSql('ALTER TABLE catalog_vehicle_rules RENAME INDEX idx_97d8895d9033212a TO IDX_CATALOG_VEHICLE_RULE_TENANT');
        $this->addSql('ALTER TABLE invoice_items DROP FOREIGN KEY FK_DCC4B9F81DDDAF72');
        $this->addSql('DROP INDEX IDX_DCC4B9F81DDDAF72 ON invoice_items');
        $this->addSql('ALTER TABLE invoice_items DROP sku, DROP purchase_price_net, DROP catalog_item_id');
        $this->addSql('ALTER TABLE quote_items DROP FOREIGN KEY FK_ECE1642C1DDDAF72');
        $this->addSql('DROP INDEX IDX_ECE1642C1DDDAF72 ON quote_items');
        $this->addSql('ALTER TABLE quote_items DROP sku, DROP purchase_price_net, DROP margin_net, DROP margin_percent, DROP catalog_item_id');
    }
}

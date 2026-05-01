<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260426075000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ensure catalog module exists, enable it for demo tenant, and include it in business/enterprise plans';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("
            INSERT INTO modules (module_key, name, description, is_core_module, is_active)
            SELECT 'catalog', 'Produkte & Dienstleistungen', 'Katalog fuer Produkte, Services und Pakete', 0, 1
            FROM DUAL
            WHERE NOT EXISTS (
                SELECT 1 FROM modules WHERE module_key = 'catalog'
            )
        ");

        $this->addSql("
            UPDATE subscription_plans
            SET includes_json = JSON_SET(
                COALESCE(includes_json, JSON_OBJECT()),
                '$.modules',
                JSON_ARRAY_APPEND(
                    COALESCE(JSON_EXTRACT(includes_json, '$.modules'), JSON_ARRAY()),
                    '$',
                    'catalog'
                )
            )
            WHERE plan_key IN ('business', 'enterprise')
              AND JSON_CONTAINS(
                    COALESCE(JSON_EXTRACT(includes_json, '$.modules'), JSON_ARRAY()),
                    JSON_QUOTE('catalog')
                  ) = 0
        ");

        $this->addSql("
            INSERT INTO tenant_modules (tenant_id, module_id, is_enabled, enabled_at)
            SELECT t.id, m.id, 1, NOW()
            FROM tenants t
            JOIN modules m ON m.module_key = 'catalog'
            WHERE t.slug = 'demo'
              AND NOT EXISTS (
                SELECT 1 FROM tenant_modules tm
                WHERE tm.tenant_id = t.id AND tm.module_id = m.id
              )
        ");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("
            DELETE tm
            FROM tenant_modules tm
            JOIN tenants t ON t.id = tm.tenant_id
            JOIN modules m ON m.id = tm.module_id
            WHERE t.slug = 'demo'
              AND m.module_key = 'catalog'
        ");

        $this->addSql("
            UPDATE subscription_plans
            SET includes_json = JSON_SET(
                COALESCE(includes_json, JSON_OBJECT()),
                '$.modules',
                JSON_REMOVE(
                    COALESCE(JSON_EXTRACT(includes_json, '$.modules'), JSON_ARRAY()),
                    JSON_UNQUOTE(
                        JSON_SEARCH(
                            COALESCE(JSON_EXTRACT(includes_json, '$.modules'), JSON_ARRAY()),
                            'one',
                            'catalog'
                        )
                    )
                )
            )
            WHERE plan_key IN ('business', 'enterprise')
              AND JSON_SEARCH(
                    COALESCE(JSON_EXTRACT(includes_json, '$.modules'), JSON_ARRAY()),
                    'one',
                    'catalog'
                  ) IS NOT NULL
        ");

        $this->addSql("DELETE FROM modules WHERE module_key = 'catalog'");
    }
}

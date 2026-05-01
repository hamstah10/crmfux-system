<?php

namespace App\Controller\Admin\SuperAdmin;

use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class CatalogOverviewController extends AbstractController
{
    #[AdminRoute(path: '/catalog-overview', name: 'catalog_overview')]
    public function __invoke(EntityManagerInterface $em): Response
    {
        $sql = <<<'SQL'
SELECT
  HEX(t.id) AS tenantIdHex,
  t.name AS tenantName,
  COUNT(ci.id) AS totalItems,
  SUM(CASE WHEN ci.type = 'service' THEN 1 ELSE 0 END) AS services,
  SUM(CASE WHEN ci.type IN ('product', 'package', 'addon', 'voucher', 'fee') THEN 1 ELSE 0 END) AS products,
  SUM(CASE WHEN ci.status = 'active' THEN 1 ELSE 0 END) AS activeItems,
  SUM(CASE WHEN ci.visibility IN ('public', 'widget') THEN 1 ELSE 0 END) AS publicItems,
  MAX(COALESCE(ci.updated_at, ci.created_at)) AS lastChangedAt
FROM tenants t
LEFT JOIN catalog_items ci ON ci.tenant_id = t.id
WHERE t.is_active = 1
GROUP BY t.id, t.name
ORDER BY t.name ASC
SQL;

        $result = $em->getConnection()->executeQuery($sql)->fetchAllAssociative();
        $rows = array_map(static function (array $row): array {
            return [
                'tenantIdHex' => $row['tenantIdHex'],
                'tenantName' => $row['tenantName'],
                'totalItems' => (int) ($row['totalItems'] ?? 0),
                'products' => (int) ($row['products'] ?? 0),
                'services' => (int) ($row['services'] ?? 0),
                'activeItems' => (int) ($row['activeItems'] ?? 0),
                'publicItems' => (int) ($row['publicItems'] ?? 0),
                'lastChangedAt' => isset($row['lastChangedAt']) && $row['lastChangedAt'] !== null
                    ? new \DateTimeImmutable((string) $row['lastChangedAt'])
                    : null,
            ];
        }, $result);

        return $this->render('admin/superadmin/catalog_overview.html.twig', [
            'rows' => $rows,
        ]);
    }
}

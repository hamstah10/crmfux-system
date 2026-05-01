<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Core\Tenant;
use App\Service\Tenant\TenantModuleChecker;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Service\Attribute\Required;

abstract class AbstractCatalogCrudController extends AbstractTenantCrudController
{
    protected TenantModuleChecker $moduleChecker;

    #[Required]
    public function setModuleChecker(TenantModuleChecker $moduleChecker): void
    {
        $this->moduleChecker = $moduleChecker;
    }

    public function index(AdminContext $context): KeyValueStore|Response
    {
        $blocked = $this->guardCatalogModule();
        if ($blocked instanceof Response) {
            return $blocked;
        }

        return parent::index($context);
    }

    public function new(AdminContext $context): KeyValueStore|Response
    {
        $blocked = $this->guardCatalogModule();
        if ($blocked instanceof Response) {
            return $blocked;
        }

        return parent::new($context);
    }

    public function detail(AdminContext $context): KeyValueStore|Response
    {
        $blocked = $this->guardCatalogModule();
        if ($blocked instanceof Response) {
            return $blocked;
        }

        return parent::detail($context);
    }

    public function edit(AdminContext $context): KeyValueStore|Response
    {
        $blocked = $this->guardCatalogModule();
        if ($blocked instanceof Response) {
            return $blocked;
        }

        return parent::edit($context);
    }

    public function delete(AdminContext $context): KeyValueStore|Response
    {
        $blocked = $this->guardCatalogModule();
        if ($blocked instanceof Response) {
            return $blocked;
        }

        return parent::delete($context);
    }

    protected function guardCatalogModule(): ?Response
    {
        $tenant = $this->tenantContext->getCurrentTenant();
        if (!$tenant instanceof Tenant) {
            return null;
        }

        if ($this->moduleChecker->hasModule($tenant, 'catalog')) {
            return null;
        }

        $this->addFlash('warning', 'Das Modul "Produkte & Dienstleistungen" ist fuer diesen Mandanten nicht aktiv.');

        return $this->redirectToRoute('tenant_admin_');
    }
}

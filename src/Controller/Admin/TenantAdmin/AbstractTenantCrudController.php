<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Core\User;
use App\Service\Tenant\TenantContext;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Service\Attribute\Required;

abstract class AbstractTenantCrudController extends AbstractCrudController
{
    protected TenantContext $tenantContext;

    #[Required]
    public function setTenantContext(TenantContext $tenantContext): void
    {
        $this->tenantContext = $tenantContext;
    }

    public function createIndexQueryBuilder(
        SearchDto $searchDto,
        EntityDto $entityDto,
        FieldCollection $fields,
        FilterCollection $filters
    ): QueryBuilder {
        $qb = parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters);
        $tenant = $this->tenantContext->getCurrentTenant();
        if ($tenant !== null) {
            $qb->andWhere('entity.tenant = :_tenant')
               ->setParameter('_tenant', $tenant->getId()->toBinary());
        }
        return $qb;
    }

    public function createEntity(string $entityFqcn): object
    {
        $entity = parent::createEntity($entityFqcn);
        $tenant = $this->tenantContext->getCurrentTenant();
        if ($tenant !== null && method_exists($entity, 'setTenant')) {
            $entity->setTenant($tenant);
        }
        return $entity;
    }

    public function detail(AdminContext $context): KeyValueStore|Response
    {
        $this->denyIfWrongTenant($context);
        return parent::detail($context);
    }

    public function edit(AdminContext $context): KeyValueStore|Response
    {
        $this->denyIfWrongTenant($context);
        return parent::edit($context);
    }

    public function delete(AdminContext $context): KeyValueStore|Response
    {
        $this->denyIfWrongTenant($context);
        return parent::delete($context);
    }

    private function denyIfWrongTenant(AdminContext $context): void
    {
        $entity = $context->getEntity()->getInstance();
        if ($entity === null || !method_exists($entity, 'getTenant')) {
            return;
        }

        // Superadmin bypasses check
        $user = $this->getUser();
        if ($user instanceof User && in_array(User::ROLE_SUPER_ADMIN, $user->getRoles(), true)) {
            return;
        }

        $tenant = $this->tenantContext->getCurrentTenant();
        if ($tenant === null) {
            return;
        }

        $entityTenant = $entity->getTenant();
        if ($entityTenant === null) {
            return;
        }

        if ($entityTenant->getId()->toRfc4122() !== $tenant->getId()->toRfc4122()) {
            throw new AccessDeniedException('Zugriff verweigert: Dieser Datensatz gehört zu einem anderen Mandanten.');
        }
    }
}

<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\Core\ActivityLog;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

#[IsGranted('ROLE_SUPER_ADMIN')]
class SystemLogCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ActivityLog::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setPageTitle('index', 'Aktivitätslog');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::EDIT, Action::DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnIndex();
        yield AssociationField::new('tenant', 'Mandant');
        yield AssociationField::new('user', 'Nutzer');
        yield TextField::new('action', 'Aktion');
        yield TextField::new('entityType', 'Entität');
        yield TextField::new('entityId', 'Entitäts-ID');
        yield TextField::new('ipAddress', 'IP-Adresse');
        yield DateTimeField::new('createdAt', 'Zeit');
    }
}

<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Communication\EmailTemplate;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class EmailTemplateCrudController extends AbstractTenantCrudController
{
    public static function getEntityFqcn(): string
    {
        return EmailTemplate::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['name' => 'ASC'])
            ->setEntityLabelInSingular('E-Mail-Vorlage')
            ->setEntityLabelInPlural('E-Mail-Vorlagen')
            ->showEntityActionsInlined()
            ->setEntityPermission('ROLE_TENANT_ADMIN');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::BATCH_DELETE);
    }

    /** Show own tenant templates + global system templates (tenant IS NULL). */
    public function createIndexQueryBuilder(
        SearchDto $searchDto,
        EntityDto $entityDto,
        FieldCollection $fields,
        FilterCollection $filters
    ): QueryBuilder {
        $qb     = parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters);
        $tenant = $this->tenantContext->getCurrentTenant();

        if ($tenant !== null) {
            $qb->orWhere('entity.tenant IS NULL AND entity.isSystemTemplate = true');
        }

        return $qb;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('key', 'Schlüssel')->setMaxLength(80);
        yield TextField::new('name', 'Name');
        yield ChoiceField::new('locale', 'Sprache')->setChoices([
            'Deutsch (de)' => 'de',
            'Englisch (en)' => 'en',
            'Niederländisch (nl)' => 'nl',
            'Französisch (fr)' => 'fr',
            'Italienisch (it)' => 'it',
            'Spanisch (es)' => 'es',
            'Polnisch (pl)' => 'pl',
        ]);
        yield TextField::new('subject', 'Betreff');
        yield BooleanField::new('isActive', 'Aktiv');
        yield BooleanField::new('isSystemTemplate', 'Systemvorlage')->onlyOnIndex();
        yield DateTimeField::new('updatedAt', 'Zuletzt geändert')->onlyOnIndex()->setRequired(false);

        yield TextareaField::new('body', 'Inhalt (HTML)')
            ->setNumOfRows(20)
            ->onlyOnForms();

        yield TextareaField::new('body', 'Vorschau')
            ->renderAsHtml()
            ->onlyOnDetail();
    }
}

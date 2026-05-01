<?php

namespace App\Controller\Admin\SuperAdmin;

use App\EasyAdmin\Field\TranslationField;
use App\Entity\Core\TenantTextTemplate;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

class TenantTextTemplateCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return TenantTextTemplate::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Textvorlage')
            ->setEntityLabelInPlural('Textvorlagen')
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions;
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('tenant', 'Tenant');
        yield TextField::new('type', 'Typ');
        yield TextField::new('templateKey', 'Key');
        yield BooleanField::new('isDefault', 'Default');
        yield TextField::new('title', 'Titel')->onlyOnIndex();
        yield TextField::new('subject', 'Betreff')->onlyOnIndex();

        yield FormField::addFieldset('Übersetzungen')->onlyOnForms();
        yield TranslationField::new('translations', 'Inhalte')
            ->setFormTypeOptions([
                'label' => false,
                'translatable_class' => TenantTextTemplate::class,
                'children' => [
                    'title' => [
                        'child_type' => TextType::class,
                        'label' => 'Titel',
                        'required' => false,
                    ],
                    'subject' => [
                        'child_type' => TextType::class,
                        'label' => 'Betreff',
                        'required' => false,
                    ],
                    'content' => [
                        'child_type' => TextareaType::class,
                        'label' => 'Inhalt',
                        'required' => false,
                        'attr' => ['rows' => 8],
                    ],
                ],
            ])
            ->onlyOnForms();
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof TenantTextTemplate) {
            $entityInstance->mergeNewTranslations();
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof TenantTextTemplate) {
            $entityInstance->mergeNewTranslations();
        }

        parent::updateEntity($entityManager, $entityInstance);
    }
}

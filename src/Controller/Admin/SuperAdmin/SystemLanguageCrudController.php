<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\Core\SystemLanguage;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class SystemLanguageCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return SystemLanguage::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Sprache')
            ->setEntityLabelInPlural('Sprachen')
            ->setDefaultSort(['sortOrder' => 'ASC', 'name' => 'ASC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('code', 'Code');
        yield TextField::new('name', 'Name');
        yield TextField::new('nativeName', 'Native Name')->setRequired(false);
        yield BooleanField::new('isActive', 'Aktiv');
        yield BooleanField::new('isDefault', 'Standard');
        yield IntegerField::new('sortOrder', 'Sortierung');

        yield FormField::addFieldset('System')->onlyOnForms();
        yield DateTimeField::new('createdAt', 'Erstellt')->onlyOnForms()->setFormTypeOption('disabled', true);
        yield DateTimeField::new('updatedAt', 'Aktualisiert')->onlyOnForms()->setFormTypeOption('disabled', true);
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof SystemLanguage && $entityInstance->isDefault()) {
            $this->unsetOtherDefaults($entityManager, $entityInstance);
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof SystemLanguage && $entityInstance->isDefault()) {
            $this->unsetOtherDefaults($entityManager, $entityInstance);
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    private function unsetOtherDefaults(EntityManagerInterface $entityManager, SystemLanguage $current): void
    {
        $all = $entityManager->getRepository(SystemLanguage::class)->findBy(['isDefault' => true]);
        foreach ($all as $item) {
            if ($item->getId() !== $current->getId()) {
                $item->setIsDefault(false);
                $entityManager->persist($item);
            }
        }
    }
}


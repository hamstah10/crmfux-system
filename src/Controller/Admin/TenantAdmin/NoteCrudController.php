<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\CRM\Note;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpFoundation\RequestStack;

class NoteCrudController extends AbstractTenantCrudController
{
    public function __construct(
        private readonly RequestStack $requestStack,
    ) {}

    public static function getEntityFqcn(): string
    {
        return Note::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setEntityLabelInSingular('Notiz')
            ->setEntityLabelInPlural('Notizen');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->remove(Crud::PAGE_INDEX, Action::EDIT)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function createEntity(string $entityFqcn): object
    {
        /** @var Note $note */
        $note = parent::createEntity($entityFqcn);

        $request = $this->requestStack->getCurrentRequest();
        if ($request) {
            if ($request->query->has('entityType')) {
                $note->setEntityType($request->query->getString('entityType'));
            }
            if ($request->query->has('entityId')) {
                $note->setEntityId($request->query->getString('entityId'));
            }
        }

        $user = $this->getUser();
        if ($user) {
            $note->setAuthor($user);
        }

        return $note;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnIndex();
        yield ChoiceField::new('entityType', 'Typ')
            ->setChoices([
                'Lead'        => 'Lead',
                'Kunde'       => 'Customer',
                'Fahrzeug'    => 'Vehicle',
                'Angebot'     => 'Quote',
                'Auftrag'     => 'Order',
                'Termin'      => 'Appointment',
            ]);
        yield TextField::new('entityId', 'Datensatz-ID')->onlyOnForms();
        yield AssociationField::new('author', 'Autor')->onlyOnDetail();
        yield TextareaField::new('content', 'Notiz');
        yield BooleanField::new('isInternal', 'Intern');
        yield DateTimeField::new('createdAt', 'Erstellt')->onlyOnIndex();
    }
}

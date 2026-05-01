<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\CRM\FollowUp;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

class FollowUpCrudController extends AbstractTenantCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {}

    public static function getEntityFqcn(): string
    {
        return FollowUp::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['dueAt' => 'ASC'])
            ->setEntityLabelInSingular('Follow-up')
            ->setEntityLabelInPlural('Follow-ups');
    }

    public function configureActions(Actions $actions): Actions
    {
        $doneAction = Action::new('markDone', 'Erledigt', 'fa fa-check-circle')
            ->linkToCrudAction('markDone')
            ->displayIf(fn(FollowUp $f) => !$f->isDone())
            ->addCssClass('btn btn-success btn-sm');

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $doneAction)
            ->add(Crud::PAGE_DETAIL, $doneAction);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnIndex();
        yield TextField::new('title', 'Titel');
        yield ChoiceField::new('priority', 'Priorität')
            ->setChoices(['Hoch' => 'high', 'Mittel' => 'medium', 'Niedrig' => 'low'])
            ->renderAsBadges(['high' => 'danger', 'medium' => 'warning', 'low' => 'secondary']);
        yield AssociationField::new('assignedTo', 'Zugewiesen')->onlyOnForms();
        yield AssociationField::new('lead', 'Lead')->onlyOnForms();
        yield AssociationField::new('customer', 'Kunde')->onlyOnForms();
        yield TextareaField::new('description', 'Beschreibung')->onlyOnForms();
        yield DateTimeField::new('dueAt', 'Fällig am');
        yield BooleanField::new('isDone', 'Erledigt')->onlyOnIndex();
        yield DateTimeField::new('completedAt', 'Erledigt am')->onlyOnDetail();
        yield DateTimeField::new('createdAt', 'Erstellt')->onlyOnIndex();
    }

    #[AdminRoute(path: '/mark-done', name: 'mark_done')]
    public function markDone(AdminContext $context): Response
    {
        /** @var FollowUp $followUp */
        $followUp = $context->getEntity()->getInstance();
        $followUp->complete();
        $this->em->flush();

        $this->addFlash('success', 'Follow-up als erledigt markiert.');

        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->generateUrl());
    }
}

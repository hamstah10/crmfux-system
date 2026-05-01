<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\CRM\Appointment;
use App\Enum\AppointmentStatus;
use App\Enum\AppointmentType;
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
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

class AppointmentCrudController extends AbstractTenantCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {}

    public static function getEntityFqcn(): string
    {
        return Appointment::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['scheduledAt' => 'ASC'])
            ->setEntityLabelInSingular('Termin')
            ->setEntityLabelInPlural('Termine');
    }

    public function configureActions(Actions $actions): Actions
    {
        $confirmAction = Action::new('confirmAppointment', 'Bestätigen', 'fa fa-check')
            ->linkToCrudAction('confirmAppointment')
            ->displayIf(fn(Appointment $a) => $a->getStatus() === AppointmentStatus::Scheduled)
            ->addCssClass('btn btn-success btn-sm');

        $completeAction = Action::new('completeAppointment', 'Abschließen', 'fa fa-flag-checkered')
            ->linkToCrudAction('completeAppointment')
            ->displayIf(fn(Appointment $a) => in_array($a->getStatus(), [AppointmentStatus::Scheduled, AppointmentStatus::Confirmed]))
            ->addCssClass('btn btn-secondary btn-sm');

        $cancelAction = Action::new('cancelAppointment', 'Absagen', 'fa fa-times-circle')
            ->linkToCrudAction('cancelAppointment')
            ->displayIf(fn(Appointment $a) => !in_array($a->getStatus(), [AppointmentStatus::Completed, AppointmentStatus::Cancelled]))
            ->addCssClass('btn btn-danger btn-sm');

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, $confirmAction)
            ->add(Crud::PAGE_DETAIL, $completeAction)
            ->add(Crud::PAGE_DETAIL, $cancelAction);
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('startsAt', 'Datum')->onlyOnIndex();
        yield ChoiceField::new('status', 'Status')
            ->renderAsBadges([
                AppointmentStatus::Scheduled->value => 'primary',
                AppointmentStatus::Confirmed->value => 'success',
                AppointmentStatus::Completed->value => 'secondary',
                AppointmentStatus::Cancelled->value => 'danger',
            ])
            ->formatValue(fn(?AppointmentStatus $v) => $v?->label())
            ->onlyOnIndex();
        yield ChoiceField::new('type', 'Terminart')
            ->renderAsBadges()
            ->formatValue(fn(?AppointmentType $v) => $v?->label())
            ->onlyOnIndex();
        yield AssociationField::new('customer', 'Kunde')->onlyOnIndex();
        yield AssociationField::new('vehicle', 'Fahrzeug')->onlyOnIndex();
        yield AssociationField::new('order', 'Auftrag')->onlyOnIndex();
        yield AssociationField::new('assignedUser', 'Mitarbeiter')->onlyOnIndex();
        yield TextField::new('location', 'Ort')->onlyOnIndex();

        yield FormField::addFieldset('Termin')->onlyOnForms();
        yield TextField::new('title', 'Titel')->onlyOnForms();
        yield DateTimeField::new('startsAt', 'Start')->onlyOnForms();
        yield DateTimeField::new('endsAt', 'Ende')->onlyOnForms();
        yield IntegerField::new('durationMinutes', 'Dauer (Min)')->onlyOnForms();
        yield TextField::new('location', 'Ort')->onlyOnForms();

        yield ChoiceField::new('type', 'Typ')
            ->setChoices(AppointmentType::cases())
            ->setFormTypeOption('choice_label', fn(AppointmentType $t) => $t->label())
            ->onlyOnForms();

        yield FormField::addFieldset('Verknüpfung')->onlyOnForms();
        yield AssociationField::new('customer', 'Kunde')->onlyOnForms();
        yield AssociationField::new('vehicle', 'Fahrzeug')->onlyOnForms();
        yield AssociationField::new('lead', 'Lead')->onlyOnForms();
        yield AssociationField::new('order', 'Auftrag')->onlyOnForms();
        yield AssociationField::new('assignedUser', 'Mitarbeiter')->onlyOnForms();

        yield FormField::addFieldset('Status')->onlyOnForms();
        yield ChoiceField::new('status', 'Status')
            ->setChoices(AppointmentStatus::cases())
            ->setFormTypeOption('choice_label', fn(AppointmentStatus $s) => $s->label())
            ->onlyOnForms();

        yield FormField::addFieldset('Erinnerung')->onlyOnForms();
        yield TextareaField::new('description', 'Beschreibung')->onlyOnForms();
        yield TextareaField::new('notes', 'Interne Notizen')->onlyOnForms();
        yield DateTimeField::new('reminderAt', 'Erinnerung')->onlyOnForms();
        yield BooleanField::new('isReminderSent', 'Erinnerung versendet')->onlyOnForms();
    }

    #[AdminRoute(path: '/confirm', name: 'confirm')]
    public function confirmAppointment(AdminContext $context): Response
    {
        return $this->changeStatus($context, AppointmentStatus::Confirmed, 'Termin bestätigt.');
    }

    #[AdminRoute(path: '/complete', name: 'complete')]
    public function completeAppointment(AdminContext $context): Response
    {
        return $this->changeStatus($context, AppointmentStatus::Completed, 'Termin abgeschlossen.');
    }

    #[AdminRoute(path: '/cancel', name: 'cancel')]
    public function cancelAppointment(AdminContext $context): Response
    {
        return $this->changeStatus($context, AppointmentStatus::Cancelled, 'Termin abgesagt.');
    }

    private function changeStatus(AdminContext $context, AppointmentStatus $status, string $message): Response
    {
        /** @var Appointment $appointment */
        $appointment = $context->getEntity()->getInstance();
        $appointment->setStatus($status);
        $this->em->flush();

        $this->addFlash('success', $message);

        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($appointment->getId())
            ->generateUrl());
    }
}

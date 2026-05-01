<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\CRM\Order;
use App\Enum\OrderStatus;
use App\Enum\PaymentStatus;
use App\Service\Billing\InvoiceService;
use App\Service\Billing\PaymentService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

class OrderCrudController extends AbstractTenantCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly InvoiceService $invoiceService,
        private readonly PaymentService $paymentService,
    ) {}

    public static function getEntityFqcn(): string
    {
        return Order::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['scheduledAt' => 'ASC', 'createdAt' => 'DESC'])
            ->setEntityLabelInSingular('Auftrag')
            ->setEntityLabelInPlural('Aufträge');
    }

    public function configureActions(Actions $actions): Actions
    {
        $startAction = Action::new('startOrder', 'In Bearbeitung', 'fa fa-play')
            ->linkToCrudAction('markInProgress')
            ->displayIf(fn(Order $o) => $o->getStatus() === OrderStatus::Pending)
            ->addCssClass('btn btn-primary btn-sm');

        $completeAction = Action::new('completeOrder', 'Abschließen', 'fa fa-check-circle')
            ->linkToCrudAction('markCompleted')
            ->displayIf(fn(Order $o) => $o->getStatus() === OrderStatus::InProgress)
            ->addCssClass('btn btn-success btn-sm');

        $cancelAction = Action::new('cancelOrder', 'Stornieren', 'fa fa-ban')
            ->linkToCrudAction('markCancelled')
            ->displayIf(fn(Order $o) => !in_array($o->getStatus(), [OrderStatus::Completed, OrderStatus::Cancelled]))
            ->addCssClass('btn btn-danger btn-sm');

        $markPaidAction = Action::new('markPaid', 'Als bezahlt markieren', 'fa fa-euro-sign')
            ->linkToCrudAction('markPaid')
            ->displayIf(fn(Order $o) => $o->getPaymentStatus() !== PaymentStatus::Paid)
            ->addCssClass('btn btn-outline-success btn-sm');

        $createInvoiceAction = Action::new('createInvoice', 'Rechnung erstellen', 'fa fa-file-invoice')
            ->linkToCrudAction('createInvoice')
            ->displayIf(fn(Order $o) => $o->getStatus() === OrderStatus::Completed)
            ->addCssClass('btn btn-outline-primary btn-sm');

        $createPaymentLinkAction = Action::new('createPaymentLink', 'Zahlungslink', 'fa fa-link')
            ->linkToCrudAction('createPaymentLink')
            ->displayIf(fn(Order $o) => !in_array($o->getStatus(), [OrderStatus::Cancelled]))
            ->addCssClass('btn btn-outline-secondary btn-sm');

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, $startAction)
            ->add(Crud::PAGE_DETAIL, $completeAction)
            ->add(Crud::PAGE_DETAIL, $cancelAction)
            ->add(Crud::PAGE_DETAIL, $markPaidAction)
            ->add(Crud::PAGE_DETAIL, $createInvoiceAction)
            ->add(Crud::PAGE_DETAIL, $createPaymentLinkAction)
            ->add(Crud::PAGE_INDEX, $startAction)
            ->add(Crud::PAGE_INDEX, $completeAction);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('orderNumber', 'Auftragsnr.')->onlyOnIndex();
        yield ChoiceField::new('status', 'Status')
            ->renderAsBadges([
                OrderStatus::Pending->value    => 'warning',
                OrderStatus::InProgress->value => 'primary',
                OrderStatus::Completed->value  => 'success',
                OrderStatus::Cancelled->value  => 'danger',
            ])
            ->formatValue(fn(?OrderStatus $v) => $v?->label())
            ->onlyOnIndex();
        yield ChoiceField::new('paymentStatus', 'Zahlung')
            ->renderAsBadges([
                PaymentStatus::Open->value          => 'warning',
                PaymentStatus::DepositPaid->value   => 'info',
                PaymentStatus::PartiallyPaid->value => 'primary',
                PaymentStatus::Paid->value          => 'success',
                PaymentStatus::Cancelled->value     => 'danger',
                PaymentStatus::Refunded->value      => 'secondary',
            ])
            ->formatValue(fn(?PaymentStatus $v) => $v?->label())
            ->onlyOnIndex();
        yield AssociationField::new('customer', 'Kunde')->onlyOnIndex();
        yield AssociationField::new('vehicle', 'Fahrzeug')->onlyOnIndex();
        yield MoneyField::new('totalGross', 'Brutto')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->onlyOnIndex();
        yield DateTimeField::new('scheduledAt', 'Termin')->onlyOnIndex();
        yield AssociationField::new('assignedUser', 'Zuständig')->onlyOnIndex();

        yield FormField::addFieldset('Allgemein')->onlyOnForms();
        yield TextField::new('orderNumber', 'Auftragsnr.')->onlyOnForms();
        yield TextField::new('currency', 'Währung')->onlyOnForms();
        yield AssociationField::new('quote', 'Angebot')->onlyOnForms()->setRequired(false);

        yield FormField::addFieldset('Kunde / Fahrzeug')->onlyOnForms();
        yield AssociationField::new('customer', 'Kunde')->onlyOnForms();
        yield AssociationField::new('vehicle', 'Fahrzeug')->onlyOnForms();
        yield AssociationField::new('assignedUser', 'Zugewiesen')->onlyOnForms();

        yield FormField::addFieldset('Status')->onlyOnForms();
        yield ChoiceField::new('status', 'Status')
            ->setChoices(OrderStatus::cases())
            ->setFormTypeOption('choice_label', fn(OrderStatus $s) => $s->label())
            ->onlyOnForms();
        yield ChoiceField::new('paymentStatus', 'Zahlungsstatus')
            ->setChoices(PaymentStatus::cases())
            ->setFormTypeOption('choice_label', fn(PaymentStatus $s) => $s->label())
            ->onlyOnForms();

        yield FormField::addFieldset('Beträge')->onlyOnForms();
        yield MoneyField::new('subtotalNet', 'Zwischensumme Netto')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->onlyOnForms();
        yield MoneyField::new('taxAmount', 'MwSt')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->onlyOnForms();
        yield MoneyField::new('totalNet', 'Netto')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->onlyOnForms();
        yield MoneyField::new('totalGross', 'Brutto')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->onlyOnForms();

        yield FormField::addFieldset('Zeitplanung')->onlyOnForms();
        yield DateTimeField::new('scheduledAt', 'Termin')->onlyOnForms();
        yield DateTimeField::new('startedAt', 'Gestartet am')->onlyOnForms();
        yield DateTimeField::new('completedAt', 'Abgeschlossen am')->onlyOnForms();
        yield DateTimeField::new('cancelledAt', 'Storniert am')->onlyOnForms();

        yield FormField::addFieldset('Notizen')->onlyOnForms();
        yield TextareaField::new('internalNotes', 'Interne Notizen')->onlyOnForms();
        yield TextareaField::new('customerNotes', 'Kundenhinweise')->onlyOnForms();
        yield TextareaField::new('notes', 'Notizen')->onlyOnForms();
        yield TextareaField::new('cancellationReason', 'Stornierungsgrund')->onlyOnForms();
    }

    #[AdminRoute(path: '/mark-in-progress', name: 'mark_in_progress')]
    public function markInProgress(AdminContext $context): Response
    {
        return $this->changeStatus($context, OrderStatus::InProgress, 'Auftrag in Bearbeitung.');
    }

    #[AdminRoute(path: '/mark-completed', name: 'mark_completed')]
    public function markCompleted(AdminContext $context): Response
    {
        /** @var Order $order */
        $order = $context->getEntity()->getInstance();
        $order->setStatus(OrderStatus::Completed);
        $order->setCompletedAt(new \DateTimeImmutable());
        $this->em->flush();

        $this->addFlash('success', 'Auftrag abgeschlossen.');
        return $this->redirectToDetail($order);
    }

    #[AdminRoute(path: '/mark-cancelled', name: 'mark_cancelled')]
    public function markCancelled(AdminContext $context): Response
    {
        /** @var Order $order */
        $order = $context->getEntity()->getInstance();
        $order->setStatus(OrderStatus::Cancelled);
        $order->setCancelledAt(new \DateTimeImmutable());
        $this->em->flush();

        $this->addFlash('warning', 'Auftrag storniert.');
        return $this->redirectToDetail($order);
    }

    #[AdminRoute(path: '/mark-paid', name: 'mark_paid')]
    public function markPaid(AdminContext $context): Response
    {
        /** @var Order $order */
        $order = $context->getEntity()->getInstance();
        $order->setPaymentStatus(PaymentStatus::Paid);
        $this->em->flush();

        $this->addFlash('success', 'Zahlung erfasst.');
        return $this->redirectToDetail($order);
    }

    #[AdminRoute(path: '/create-invoice', name: 'create_invoice_from_order')]
    public function createInvoice(AdminContext $context): Response
    {
        /** @var Order $order */
        $order = $context->getEntity()->getInstance();
        $invoice = $this->invoiceService->createFromOrder($order, $this->getUser());

        $this->addFlash('success', 'Rechnung als Entwurf erstellt.');
        return $this->redirect($this->adminUrlGenerator
            ->setController(InvoiceCrudController::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($invoice->getId())
            ->generateUrl());
    }

    #[AdminRoute(path: '/create-payment-link', name: 'create_payment_link_from_order')]
    public function createPaymentLink(AdminContext $context): Response
    {
        /** @var Order $order */
        $order = $context->getEntity()->getInstance();
        $payment = $this->paymentService->createForOrder($order);
        $url = $this->generateUrl('public_payment_page', ['token' => $payment->getPublicToken()], UrlGeneratorInterface::ABSOLUTE_URL);
        $this->addFlash('success', 'Zahlungslink erstellt: ' . $url);
        return $this->redirectToDetail($order);
    }

    private function changeStatus(AdminContext $context, OrderStatus $status, string $message): Response
    {
        /** @var Order $order */
        $order = $context->getEntity()->getInstance();
        $order->setStatus($status);
        $this->em->flush();

        $this->addFlash('success', $message);
        return $this->redirectToDetail($order);
    }

    private function redirectToDetail(Order $order): Response
    {
        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($order->getId())
            ->generateUrl());
    }
}

<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\Billing\Payment;
use App\Service\Billing\PaymentService;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

class PaymentCrudController extends AbstractTenantCrudController
{
    public function __construct(
        private readonly PaymentService    $paymentService,
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {}

    public static function getEntityFqcn(): string
    {
        return Payment::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setEntityLabelInSingular('Zahlung')
            ->setEntityLabelInPlural('Zahlungen')
            ->showEntityActionsInlined()
            ->setEntityPermission('ROLE_TENANT_USER');
    }

    public function configureActions(Actions $actions): Actions
    {
        $markPaidAction = Action::new('markPaid', 'Als bezahlt markieren', 'fa fa-check-circle')
            ->linkToCrudAction('markPaid')
            ->displayIf(fn(Payment $p) => $p->isPending())
            ->setCssClass('btn btn-sm btn-success');

        $cancelAction = Action::new('cancelPayment', 'Stornieren', 'fa fa-ban')
            ->linkToCrudAction('cancelPayment')
            ->displayIf(fn(Payment $p) => $p->isPending())
            ->setCssClass('btn btn-sm btn-outline-danger');

        $copyLinkAction = Action::new('copyLink', 'Link kopieren', 'fa fa-link')
            ->linkToCrudAction('copyLink')
            ->setCssClass('btn btn-sm btn-outline-secondary');

        return $actions
            ->disable(Action::NEW, Action::EDIT, Action::BATCH_DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $markPaidAction)
            ->add(Crud::PAGE_INDEX, $cancelAction)
            ->add(Crud::PAGE_DETAIL, $markPaidAction)
            ->add(Crud::PAGE_DETAIL, $cancelAction);
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('createdAt', 'Erstellt')->onlyOnIndex();

        yield TextField::new('status', 'Status')->onlyOnIndex()
            ->formatValue(fn($v) => match($v) {
                'pending'   => '<span class="badge bg-warning text-dark">Ausstehend</span>',
                'paid'      => '<span class="badge bg-success">Bezahlt</span>',
                'failed'    => '<span class="badge bg-danger">Fehlgeschlagen</span>',
                'refunded'  => '<span class="badge bg-info text-dark">Erstattet</span>',
                'cancelled' => '<span class="badge bg-secondary">Storniert</span>',
                'expired'   => '<span class="badge bg-secondary">Abgelaufen</span>',
                default     => $v,
            });

        yield TextField::new('formattedAmount', 'Betrag')->onlyOnIndex();
        yield TextField::new('methodLabel', 'Methode')->onlyOnIndex();
        yield AssociationField::new('customer', 'Kunde')->setRequired(false)->onlyOnIndex();
        yield AssociationField::new('invoice', 'Rechnung')->setRequired(false)->onlyOnIndex();
        yield AssociationField::new('order', 'Auftrag')->setRequired(false)->onlyOnIndex();
        yield DateTimeField::new('paidAt', 'Bezahlt am')->onlyOnIndex()->setRequired(false);

        // Detail
        yield TextField::new('status', 'Status')->onlyOnDetail()
            ->formatValue(fn($v) => match($v) {
                'pending'   => '<span class="badge bg-warning text-dark">Ausstehend</span>',
                'paid'      => '<span class="badge bg-success">Bezahlt</span>',
                'cancelled' => '<span class="badge bg-secondary">Storniert</span>',
                'expired'   => '<span class="badge bg-secondary">Abgelaufen</span>',
                default     => $v,
            });
        yield TextField::new('formattedAmount', 'Betrag')->onlyOnDetail();
        yield TextField::new('methodLabel', 'Zahlungsart')->onlyOnDetail();
        yield TextField::new('description', 'Beschreibung')->onlyOnDetail();
        yield TextField::new('publicToken', 'Zahlungslink-Token')->onlyOnDetail();
        yield AssociationField::new('customer', 'Kunde')->onlyOnDetail();
        yield AssociationField::new('invoice', 'Rechnung')->onlyOnDetail();
        yield AssociationField::new('order', 'Auftrag')->onlyOnDetail();
        yield AssociationField::new('quote', 'Angebot')->onlyOnDetail();
        yield DateTimeField::new('expiresAt', 'Gültig bis')->onlyOnDetail()->setRequired(false);
        yield DateTimeField::new('paidAt', 'Bezahlt am')->onlyOnDetail()->setRequired(false);
        yield TextField::new('providerTransactionId', 'Provider-ID')->onlyOnDetail();
        yield TextField::new('notes', 'Notizen')->onlyOnDetail();
        yield DateTimeField::new('createdAt', 'Erstellt')->onlyOnDetail();
    }

    #[AdminRoute(path: '/mark-paid', name: 'payment_mark_paid')]
    public function markPaid(AdminContext $context): Response
    {
        /** @var Payment $payment */
        $payment = $context->getEntity()->getInstance();
        if ($payment->isPending()) {
            $this->paymentService->markPaid($payment, 'Manuell markiert durch ' . $this->getUser()?->getEmail());
            $this->addFlash('success', 'Zahlung als bezahlt markiert.');
        }
        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->generateUrl());
    }

    #[AdminRoute(path: '/cancel', name: 'payment_cancel')]
    public function cancelPayment(AdminContext $context): Response
    {
        /** @var Payment $payment */
        $payment = $context->getEntity()->getInstance();
        if ($payment->isPending()) {
            $this->paymentService->cancel($payment);
            $this->addFlash('success', 'Zahlung storniert.');
        }
        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->generateUrl());
    }

    #[AdminRoute(path: '/copy-link', name: 'payment_copy_link')]
    public function copyLink(AdminContext $context): Response
    {
        /** @var Payment $payment */
        $payment = $context->getEntity()->getInstance();
        $url = $this->generateUrl('public_payment_page', ['token' => $payment->getPublicToken()], \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL);
        $this->addFlash('success', 'Zahlungslink: ' . $url);
        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($payment->getId())
            ->generateUrl());
    }
}

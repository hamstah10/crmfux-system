<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\PlatformBilling\PlatformInvoice;
use App\Service\PlatformBilling\PlatformBillingPdfService;
use App\Service\PlatformBilling\PlatformInvoiceService;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class PlatformInvoiceCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly PlatformInvoiceService $invoiceService,
        private readonly PlatformBillingPdfService $pdfService,
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return PlatformInvoice::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['invoiceDate' => 'DESC'])
            ->setEntityLabelInSingular('SaaS-Rechnung')
            ->setEntityLabelInPlural('SaaS-Rechnungen');
    }

    public function configureActions(Actions $actions): Actions
    {
        $markPaid = Action::new('markPaid', 'Als bezahlt markieren', 'fa fa-check')
            ->linkToCrudAction('markPaid')
            ->addCssClass('btn btn-success btn-sm')
            ->displayIf(fn (PlatformInvoice $i) => !in_array($i->getStatus(), ['paid', 'cancelled'], true));

        $cancel = Action::new('cancel', 'Stornieren', 'fa fa-ban')
            ->linkToCrudAction('cancelInvoice')
            ->addCssClass('btn btn-danger btn-sm')
            ->displayIf(fn (PlatformInvoice $i) => !in_array($i->getStatus(), ['paid', 'cancelled'], true));

        $pdf = Action::new('pdf', 'PDF anzeigen', 'fa fa-file-pdf')
            ->linkToCrudAction('showPdf')
            ->addCssClass('btn btn-outline-secondary btn-sm');

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $pdf)
            ->add(Crud::PAGE_DETAIL, $pdf)
            ->add(Crud::PAGE_DETAIL, $markPaid)
            ->add(Crud::PAGE_DETAIL, $cancel)
            ->disable(Action::DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('invoiceNumber', 'Rechnungsnr.');
        yield AssociationField::new('tenant', 'Mandant');
        yield ChoiceField::new('status', 'Status')->setChoices([
            'Draft' => 'draft',
            'Erstellt' => 'created',
            'Gesendet' => 'sent',
            'Bezahlt' => 'paid',
            'Überfällig' => 'overdue',
            'Storniert' => 'cancelled',
            'Fehler' => 'error',
        ])->renderAsBadges();
        yield ChoiceField::new('paymentStatus', 'Zahlung')->setChoices([
            'Offen' => 'open',
            'Bezahlt' => 'paid',
            'Teilweise bezahlt' => 'partially_paid',
            'Fehlgeschlagen' => 'failed',
            'Erstattet' => 'refunded',
            'Storniert' => 'cancelled',
        ])->renderAsBadges();
        yield MoneyField::new('netAmount', 'Betrag (Netto)')
            ->setCurrencyPropertyPath('currency')
            ->setStoredAsCents(false);
        yield DateField::new('invoiceDate', 'Rechnungsdatum');
        yield DateField::new('dueDate', 'Fällig am');
        yield TextField::new('provider', 'Provider')->onlyOnIndex();

        yield FormField::addFieldset('Details')->onlyOnForms();
        yield AssociationField::new('subscription', 'Abo')->onlyOnForms()->setRequired(false);
        yield MoneyField::new('netAmount', 'Betrag (Netto)')
            ->setCurrencyPropertyPath('currency')
            ->setStoredAsCents(false)
            ->onlyOnForms();
        yield TextField::new('taxRate', 'Steuersatz (%)')->onlyOnForms()->setHelp('z.B. 19.00 für 19 % MwSt.');
        yield TextField::new('currency', 'Währung')->onlyOnForms();
        yield DateTimeField::new('paidAt', 'Bezahlt am')->onlyOnForms()->setRequired(false);
        yield DateTimeField::new('cancelledAt', 'Storniert am')->onlyOnForms()->setRequired(false);
        yield TextField::new('provider', 'Provider')->onlyOnForms();
        yield TextField::new('externalInvoiceId', 'Externe ID')->onlyOnForms()->setRequired(false);
        yield TextField::new('externalUrl', 'Externe URL')->onlyOnForms()->setRequired(false);
        yield TextField::new('pdfPath', 'PDF Pfad')->onlyOnForms()->setRequired(false);

        yield FormField::addFieldset('Notizen / Snapshot')->onlyOnForms();
        yield TextareaField::new('notes', 'Notizen')->onlyOnForms()->setRequired(false);
        yield TextareaField::new('customerSnapshot', 'Kundensnapshot (JSON)')->onlyOnDetail()
            ->formatValue(static fn (?array $value): string => $value ? json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '' : '');
    }

    #[AdminRoute(path: '/mark-paid', name: 'mark_platform_invoice_paid')]
    public function markPaid(AdminContext $context): Response
    {
        /** @var PlatformInvoice $invoice */
        $invoice = $context->getEntity()->getInstance();
        $this->invoiceService->markAsPaid($invoice);

        $this->addFlash('success', 'SaaS-Rechnung wurde als bezahlt markiert.');

        return $this->redirectToDetail($invoice);
    }

    #[AdminRoute(path: '/cancel', name: 'cancel_platform_invoice')]
    public function cancelInvoice(AdminContext $context): Response
    {
        /** @var PlatformInvoice $invoice */
        $invoice = $context->getEntity()->getInstance();
        $this->invoiceService->cancelInvoice($invoice);

        $this->addFlash('warning', 'SaaS-Rechnung wurde storniert.');

        return $this->redirectToDetail($invoice);
    }

    #[AdminRoute(path: '/pdf', name: 'platform_invoice_pdf')]
    public function showPdf(AdminContext $context): Response
    {
        /** @var PlatformInvoice $invoice */
        $invoice = $context->getEntity()->getInstance();

        return $this->pdfService->pdfResponse($invoice);
    }

    private function redirectToDetail(PlatformInvoice $invoice): Response
    {
        return $this->redirect($this->adminUrlGenerator
            ->setDashboard(DashboardController::class)
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($invoice->getId())
            ->generateUrl());
    }
}

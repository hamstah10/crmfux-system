<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\Core\TenantSubscription;
use App\Service\PlatformBilling\PlatformInvoiceService;
use App\Service\PlatformBilling\PlatformSubscriptionService;
use App\Service\PlatformBilling\PricingService;
use Doctrine\ORM\EntityManagerInterface;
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
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class TenantSubscriptionCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly PlatformSubscriptionService $subscriptionService,
        private readonly PlatformInvoiceService $invoiceService,
        private readonly PricingService $pricingService,
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return TenantSubscription::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setEntityLabelInSingular('Abo')
            ->setEntityLabelInPlural('Abos');
    }

    public function configureActions(Actions $actions): Actions
    {
        $activate = Action::new('activate', 'Aktivieren', 'fa fa-play')
            ->linkToCrudAction('activateSubscription')
            ->addCssClass('btn btn-success btn-sm')
            ->displayIf(fn (TenantSubscription $s) => in_array($s->getStatus(), ['trial', 'paused', 'past_due'], true));

        $pastDue = Action::new('pastDue', 'Als überfällig markieren', 'fa fa-exclamation-triangle')
            ->linkToCrudAction('markPastDue')
            ->addCssClass('btn btn-warning btn-sm')
            ->displayIf(fn (TenantSubscription $s) => $s->getStatus() === 'active');

        $cancel = Action::new('cancel', 'Kündigen', 'fa fa-ban')
            ->linkToCrudAction('cancelSubscription')
            ->addCssClass('btn btn-danger btn-sm')
            ->displayIf(fn (TenantSubscription $s) => in_array($s->getStatus(), ['active', 'trial', 'past_due', 'paused'], true));

        $invoice = Action::new('createInvoice', 'Rechnung erstellen', 'fa fa-file-invoice-dollar')
            ->linkToCrudAction('createInvoice')
            ->addCssClass('btn btn-primary btn-sm')
            ->displayIf(fn (TenantSubscription $s) => in_array($s->getStatus(), ['active', 'trial', 'past_due'], true));

        $syncModules = Action::new('syncModules', 'Module synchronisieren', 'fa fa-toggle-on')
            ->linkToCrudAction('syncModules')
            ->addCssClass('btn btn-info btn-sm');

        $recalc = Action::new('recalcPrice', 'Preis neu berechnen', 'fa fa-calculator')
            ->linkToCrudAction('recalculatePrice')
            ->addCssClass('btn btn-secondary btn-sm');

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $activate)
            ->add(Crud::PAGE_INDEX, $pastDue)
            ->add(Crud::PAGE_INDEX, $cancel)
            ->add(Crud::PAGE_INDEX, $invoice)
            ->add(Crud::PAGE_INDEX, $syncModules)
            ->add(Crud::PAGE_INDEX, $recalc)
            ->add(Crud::PAGE_DETAIL, $activate)
            ->add(Crud::PAGE_DETAIL, $pastDue)
            ->add(Crud::PAGE_DETAIL, $cancel)
            ->add(Crud::PAGE_DETAIL, $invoice)
            ->add(Crud::PAGE_DETAIL, $syncModules)
            ->add(Crud::PAGE_DETAIL, $recalc);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('tenant', 'Mandant');
        yield AssociationField::new('plan', 'Paket');
        yield ChoiceField::new('status', 'Status')->setChoices([
            'Trial' => 'trial',
            'Aktiv' => 'active',
            'Überfällig' => 'past_due',
            'Gekündigt' => 'cancelled',
            'Beendet' => 'ended',
            'Pausiert' => 'paused',
        ])->renderAsBadges();
        yield ChoiceField::new('billingInterval', 'Intervall')->setChoices([
            'Monatlich' => 'monthly',
            'Jährlich' => 'yearly',
        ])->renderAsBadges();
        yield MoneyField::new('priceGross', 'Preis brutto')
            ->setCurrencyPropertyPath('currency')
            ->setStoredAsCents(false);
        yield DateField::new('currentPeriodEnd', 'Laufzeit bis');
        yield DateField::new('nextBillingAt', 'Nächste Abrechnung');
        yield ChoiceField::new('paymentStatus', 'Zahlung')->setChoices([
            'Offen' => 'open',
            'Bezahlt' => 'paid',
            'Fehlgeschlagen' => 'failed',
            'Überfällig' => 'past_due',
            'Storniert' => 'cancelled',
        ])->renderAsBadges();

        yield FormField::addFieldset('Zeitraum')->onlyOnForms();
        yield DateField::new('currentPeriodStart', 'Start')->onlyOnForms();
        yield DateField::new('currentPeriodEnd', 'Ende')->onlyOnForms();
        yield DateField::new('trialEndsAt', 'Trial bis')->onlyOnForms()->setRequired(false);
        yield DateField::new('cancelledAt', 'Gekündigt am')->onlyOnForms()->setRequired(false);
        yield DateField::new('endsAt', 'Endet am')->onlyOnForms()->setRequired(false);

        yield FormField::addFieldset('Preise')->onlyOnForms();
        yield MoneyField::new('priceNet', 'Netto')
            ->setCurrencyPropertyPath('currency')
            ->setStoredAsCents(false)
            ->onlyOnForms()
            ->setRequired(false);
        yield TextField::new('taxRate', 'MwSt %')->onlyOnForms();
        yield MoneyField::new('priceGross', 'Brutto')
            ->setCurrencyPropertyPath('currency')
            ->setStoredAsCents(false)
            ->onlyOnForms()
            ->setRequired(false);
        yield TextField::new('currency', 'Währung')->onlyOnForms();

        yield FormField::addFieldset('Notizen')->onlyOnForms();
        yield TextareaField::new('notes', 'Notizen')->onlyOnForms()->setRequired(false);

        yield FormField::addFieldset('System')->onlyOnForms();
        yield DateTimeField::new('createdAt', 'Erstellt')->onlyOnForms()->setFormTypeOption('disabled', true);
        yield DateTimeField::new('updatedAt', 'Aktualisiert')->onlyOnForms()->setFormTypeOption('disabled', true);
    }

    #[AdminRoute(path: '/activate', name: 'activate_subscription')]
    public function activateSubscription(AdminContext $context): Response
    {
        /** @var TenantSubscription $subscription */
        $subscription = $context->getEntity()->getInstance();
        $this->subscriptionService->activateSubscription($subscription);

        $this->addFlash('success', 'Abo wurde aktiviert.');

        return $this->redirectToDetail($subscription);
    }

    #[AdminRoute(path: '/past-due', name: 'mark_subscription_past_due')]
    public function markPastDue(AdminContext $context): Response
    {
        /** @var TenantSubscription $subscription */
        $subscription = $context->getEntity()->getInstance();
        $this->subscriptionService->markPastDue($subscription);

        $this->addFlash('warning', 'Abo wurde als überfällig markiert.');

        return $this->redirectToDetail($subscription);
    }

    #[AdminRoute(path: '/cancel', name: 'cancel_subscription')]
    public function cancelSubscription(AdminContext $context): Response
    {
        /** @var TenantSubscription $subscription */
        $subscription = $context->getEntity()->getInstance();
        $this->subscriptionService->cancelSubscription($subscription);

        $this->addFlash('warning', 'Abo wurde gekündigt.');

        return $this->redirectToDetail($subscription);
    }

    #[AdminRoute(path: '/invoice', name: 'invoice_subscription')]
    public function createInvoice(AdminContext $context): Response
    {
        /** @var TenantSubscription $subscription */
        $subscription = $context->getEntity()->getInstance();
        $invoice = $this->invoiceService->createInvoiceForSubscription($subscription);

        $this->addFlash('success', sprintf('SaaS-Rechnung %s wurde erstellt.', $invoice->getInvoiceNumber()));

        return $this->redirect($this->adminUrlGenerator
            ->setDashboard(DashboardController::class)
            ->setController(PlatformInvoiceCrudController::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($invoice->getId())
            ->generateUrl());
    }

    #[AdminRoute(path: '/recalculate-price', name: 'recalc_subscription_price')]
    public function recalculatePrice(AdminContext $context): Response
    {
        /** @var TenantSubscription $subscription */
        $subscription = $context->getEntity()->getInstance();
        $this->pricingService->applyPriceToSubscription($subscription);
        $this->em->flush();

        $this->addFlash('success', sprintf('Preis neu berechnet: %s €', $subscription->getTotalGross() ?? '0.00'));

        return $this->redirectToDetail($subscription);
    }

    #[AdminRoute(path: '/sync-modules', name: 'sync_subscription_modules')]
    public function syncModules(AdminContext $context): Response
    {
        /** @var TenantSubscription $subscription */
        $subscription = $context->getEntity()->getInstance();
        $this->subscriptionService->syncModulesFromPlan($subscription);

        $this->addFlash('success', 'Module wurden aus dem Paket synchronisiert.');

        return $this->redirectToDetail($subscription);
    }

    private function redirectToDetail(TenantSubscription $subscription): Response
    {
        return new RedirectResponse($this->adminUrlGenerator
            ->setDashboard(DashboardController::class)
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($subscription->getId())
            ->generateUrl());
    }
}

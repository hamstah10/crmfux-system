<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\PlatformBilling\PlatformPayment;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class PlatformPaymentCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return PlatformPayment::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setEntityLabelInSingular('Zahlung')
            ->setEntityLabelInPlural('Zahlungen');
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('tenant', 'Mandant');
        yield AssociationField::new('invoice', 'Rechnung')->setRequired(false);
        yield ChoiceField::new('provider', 'Provider')->setChoices([
            'Manuell' => 'manual',
            'Stripe' => 'stripe',
            'PayPal' => 'paypal',
            'Banküberweisung' => 'bank_transfer',
            'Lexoffice' => 'lexoffice',
        ]);
        yield MoneyField::new('amount', 'Betrag')
            ->setCurrencyPropertyPath('currency')
            ->setStoredAsCents(false);
        yield TextField::new('currency', 'Währung');
        yield ChoiceField::new('status', 'Status')->setChoices([
            'Offen' => 'open',
            'Bezahlt' => 'paid',
            'Fehlgeschlagen' => 'failed',
            'Erstattet' => 'refunded',
            'Storniert' => 'cancelled',
        ])->renderAsBadges();
        yield DateTimeField::new('paidAt', 'Bezahlt am')->setRequired(false);
        yield DateTimeField::new('failedAt', 'Fehlgeschlagen am')->setRequired(false);
        yield TextField::new('providerPaymentId', 'Provider-Zahlungs-ID')->setRequired(false);
        yield TextareaField::new('failureReason', 'Fehlergrund')->setRequired(false);
        yield DateTimeField::new('createdAt', 'Erstellt')->onlyOnDetail();
    }
}

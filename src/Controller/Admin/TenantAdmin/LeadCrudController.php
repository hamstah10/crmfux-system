<?php

namespace App\Controller\Admin\TenantAdmin;

use App\Entity\CRM\Lead;
use App\Enum\LeadSourceModule;
use App\Enum\LeadStatus;
use App\Service\CRM\LeadConversionService;
use App\Service\CRM\LeadPayloadHelper;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CodeEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class LeadCrudController extends AbstractTenantCrudController
{
    public function __construct(
        private readonly LeadConversionService $conversionService,
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly LeadPayloadHelper $payloadHelper,
    ) {}

    public static function getEntityFqcn(): string
    {
        return Lead::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $convertAction = Action::new('convertToCustomer', 'In Kunde umwandeln', 'fa fa-user-plus')
            ->linkToCrudAction('convertToCustomer')
            ->displayIf(fn(Lead $l) => !$l->isConverted())
            ->addCssClass('btn btn-success btn-sm');

        $lostAction = Action::new('markAsLost', 'Als verloren markieren', 'fa fa-times')
            ->linkToCrudAction('markAsLost')
            ->displayIf(fn(Lead $l) => !$l->isConverted() && $l->getStatus() !== LeadStatus::Lost)
            ->addCssClass('btn btn-danger btn-sm');

        return $actions
            ->add(Crud::PAGE_INDEX, $convertAction)
            ->add(Crud::PAGE_DETAIL, $convertAction)
            ->add(Crud::PAGE_DETAIL, $lostAction)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        $sourceModuleChoices = array_combine(
            array_map(fn(LeadSourceModule $m) => $m->label(), LeadSourceModule::cases()),
            array_map(fn(LeadSourceModule $m) => $m->value, LeadSourceModule::cases()),
        );

        // Index
        yield TextField::new('leadNumber', 'Lead-Nr.')->onlyOnIndex();
        yield ChoiceField::new('status', 'Status')
            ->renderAsBadges([
                LeadStatus::New->value        => 'primary',
                LeadStatus::Contacted->value  => 'warning',
                LeadStatus::InProgress->value => 'warning',
                LeadStatus::Qualified->value  => 'info',
                LeadStatus::Converted->value  => 'success',
                LeadStatus::Lost->value       => 'danger',
                LeadStatus::Spam->value       => 'secondary',
            ])
            ->formatValue(fn(?LeadStatus $v) => $v?->label())
            ->onlyOnIndex();
        yield ChoiceField::new('priority', 'Priorität')
            ->setChoices(['Niedrig' => 'low', 'Normal' => 'normal', 'Hoch' => 'high', 'Dringend' => 'urgent'])
            ->renderAsBadges()
            ->onlyOnIndex();
        yield TextField::new('displayName', 'Name/Firma')->onlyOnIndex();
        yield TextField::new('companyName', 'Firma')->onlyOnIndex();
        yield EmailField::new('email', 'E-Mail')->onlyOnIndex();
        yield TextField::new('phone', 'Telefon')->onlyOnIndex();
        yield ChoiceField::new('sourceModule', 'Modul')
            ->setChoices($sourceModuleChoices)
            ->formatValue(fn(mixed $v) => $v instanceof LeadSourceModule ? $v->label() : ($v ? LeadSourceModule::fromStringOrUnknown((string)$v)->label() : null))
            ->onlyOnIndex();
        yield TextField::new('vehicleSummary', 'Fahrzeug')->onlyOnIndex();
        yield TextField::new('requestedStage', 'Stage')->onlyOnIndex();
        yield DateTimeField::new('createdAt', 'Datum')->onlyOnIndex();
        yield DateTimeField::new('nextFollowUpAt', 'Nächstes Follow-up')->onlyOnIndex();

        // Form panels
        yield FormField::addFieldset('Allgemein')->onlyOnForms();
        yield TextField::new('leadNumber', 'Lead-Nr.')->onlyOnForms();
        yield ChoiceField::new('source', 'Quelle')
            ->setChoices([
                'Website' => 'website',
                'Widget' => 'widget',
                'Telefon' => 'phone',
                'E-Mail' => 'email',
                'WhatsApp' => 'whatsapp',
                'Instagram' => 'instagram',
                'Facebook' => 'facebook',
                'Google Ads' => 'google_ads',
                'Empfehlung' => 'referral',
                'Manuell' => 'manual',
                'Sonstiges' => 'other',
            ])
            ->onlyOnForms();
        yield ChoiceField::new('sourceModule', 'Website-Modul')
            ->setChoices($sourceModuleChoices)
            ->setRequired(false)
            ->onlyOnForms();
        yield TextField::new('sourceDetail', 'Quelle URL')->onlyOnForms()->setRequired(false);
        yield TextField::new('sourceComponent', 'Komponente')->onlyOnForms()->setRequired(false);
        yield TextField::new('campaign', 'Kampagne')->onlyOnForms()->setRequired(false);
        yield TextField::new('referrerUrl', 'Referrer URL')->onlyOnForms()->setRequired(false);

        yield FormField::addFieldset('Kontakt')->onlyOnForms();
        yield ChoiceField::new('salutation', 'Anrede')
            ->setChoices(['Herr' => 'mr', 'Frau' => 'mrs', 'Divers' => 'diverse'])
            ->setRequired(false)
            ->onlyOnForms();
        yield TextField::new('firstName', 'Vorname')->onlyOnForms();
        yield TextField::new('lastName', 'Nachname')->onlyOnForms();
        yield TextField::new('companyName', 'Firma')->onlyOnForms();
        yield EmailField::new('email', 'E-Mail')->onlyOnForms();
        yield TextField::new('phone', 'Telefon')->onlyOnForms();
        yield TextField::new('mobile', 'Mobil')->onlyOnForms();
        yield ChoiceField::new('preferredContactMethod', 'Bevorzugter Kontakt')
            ->setChoices([
                'Telefon' => 'phone',
                'E-Mail' => 'email',
                'WhatsApp' => 'whatsapp',
                'SMS' => 'sms',
            ])
            ->setRequired(false)
            ->onlyOnForms();

        yield FormField::addFieldset('Adresse')->onlyOnForms();
        yield TextField::new('street', 'Straße')->onlyOnForms();
        yield TextField::new('houseNumber', 'Hausnr.')->onlyOnForms();
        yield TextField::new('postalCode', 'PLZ')->onlyOnForms();
        yield TextField::new('city', 'Stadt')->onlyOnForms();
        yield TextField::new('country', 'Land')->onlyOnForms();

        yield FormField::addFieldset('Fahrzeug')->onlyOnForms();
        yield TextField::new('vehicleMake', 'Marke')->onlyOnForms();
        yield TextField::new('vehicleModel', 'Modell')->onlyOnForms();
        yield TextField::new('vehicleGeneration', 'Generation')->onlyOnForms();
        yield TextField::new('vehicleEngine', 'Motor')->onlyOnForms();
        yield IntegerField::new('vehicleYear', 'Baujahr')->onlyOnForms();
        yield TextField::new('vehicleFuelType', 'Kraftstoff')->onlyOnForms();
        yield TextField::new('vehicleGearbox', 'Getriebe')->onlyOnForms();
        yield TextField::new('vehicleVin', 'FIN/VIN')->onlyOnForms();
        yield TextField::new('vehicleLicensePlate', 'Kennzeichen')->onlyOnForms();
        yield IntegerField::new('vehicleMileage', 'Kilometerstand')->onlyOnForms();

        yield FormField::addFieldset('Anfrage')->onlyOnForms();
        yield TextField::new('requestedStage', 'Gewünschte Stage')->onlyOnForms();
        yield TextField::new('requestedService', 'Gewünschter Service')->onlyOnForms();
        yield IntegerField::new('stockHp', 'Serie PS')->onlyOnForms();
        yield IntegerField::new('stockNm', 'Serie Nm')->onlyOnForms();
        yield IntegerField::new('tunedHp', 'Tuning PS')->onlyOnForms();
        yield IntegerField::new('tunedNm', 'Tuning Nm')->onlyOnForms();
        yield MoneyField::new('budget', 'Budget')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->onlyOnForms();
        yield TextareaField::new('notes', 'Notizen')->onlyOnForms();

        yield FormField::addFieldset('Interne Notizen')->onlyOnForms();
        yield TextareaField::new('internalNotes', 'Interne Notizen')->onlyOnForms()->setRequired(false);

        yield FormField::addFieldset('Website-Formularfelder')->onlyOnDetail();
        yield TextField::new('sourceModule', 'Modul')
            ->formatValue(fn(mixed $v) => $v instanceof LeadSourceModule ? $v->label() : ($v ? LeadSourceModule::fromStringOrUnknown((string)$v)->label() : '—'))
            ->onlyOnDetail();
        yield TextField::new('sourceDetail', 'Quell-URL')->onlyOnDetail();
        yield TextField::new('sourceComponent', 'Komponente')->onlyOnDetail();
        yield TextField::new('utmSource', 'UTM Source')->onlyOnDetail();
        yield TextField::new('utmMedium', 'UTM Medium')->onlyOnDetail();
        yield TextField::new('utmCampaign', 'UTM Campaign')->onlyOnDetail();
        yield TextField::new('ipAddress', 'IP-Adresse')->onlyOnDetail();
        yield DateTimeField::new('privacyAcceptedAt', 'Datenschutz akzeptiert')->onlyOnDetail();
        yield TextField::new('payloadSummary', 'Formulardetails')
            ->renderAsHtml()
            ->formatValue(fn(mixed $v, Lead $lead) => $this->payloadHelper->renderPayloadHtml($lead->getPayload(), $lead->getSourceModule()))
            ->onlyOnDetail();

        yield FormField::addFieldset('Status')->onlyOnForms();
        yield ChoiceField::new('status', 'Status')
            ->setChoices(LeadStatus::cases())
            ->setFormTypeOption('choice_label', fn(LeadStatus $s) => $s->label())
            ->onlyOnForms();
        yield ChoiceField::new('priority', 'Priorität')
            ->setChoices(['Niedrig' => 'low', 'Normal' => 'normal', 'Hoch' => 'high', 'Dringend' => 'urgent'])
            ->onlyOnForms();
        yield AssociationField::new('assignedUser', 'Zugewiesen')->onlyOnForms();
        yield DateTimeField::new('lastContactAt', 'Letzter Kontakt')->onlyOnForms();
        yield DateTimeField::new('nextFollowUpAt', 'Nächster Kontakt')->onlyOnForms();
        yield TextareaField::new('lostReason', 'Verlustgrund')->onlyOnForms();
        yield TextField::new('apiVehicleId', 'API Fahrzeug-ID')->onlyOnForms()->setRequired(false);

        yield FormField::addFieldset('Conversion')->onlyOnForms();
        yield DateTimeField::new('qualifiedAt', 'Qualifiziert am')->onlyOnForms();
        yield DateTimeField::new('convertedAt', 'Konvertiert am')->onlyOnForms();
        yield AssociationField::new('convertedCustomer', 'Konvertierter Kunde')->onlyOnForms();
        yield AssociationField::new('convertedVehicle', 'Konvertiertes Fahrzeug')->onlyOnForms();
    }

    #[AdminRoute(path: '/convert-to-customer', name: 'convert_to_customer')]
    public function convertToCustomer(AdminContext $context): Response
    {
        /** @var Lead $lead */
        $lead = $context->getEntity()->getInstance();
        $user = $this->getUser();

        try {
            $customer = $this->conversionService->convertLeadToCustomer($lead, $user);
            $this->addFlash('success', 'Lead erfolgreich in Kunden umgewandelt.');

            $url = $this->adminUrlGenerator
                ->setController(CustomerCrudController::class)
                ->setAction(Action::DETAIL)
                ->setEntityId($customer->getId())
                ->generateUrl();

            return new RedirectResponse($url);
        } catch (\LogicException $e) {
            $this->addFlash('danger', $e->getMessage());
            return $this->redirect($this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::INDEX)
                ->generateUrl());
        }
    }

    #[AdminRoute(path: '/mark-as-lost', name: 'mark_as_lost')]
    public function markAsLost(AdminContext $context): Response
    {
        /** @var Lead $lead */
        $lead = $context->getEntity()->getInstance();
        $lead->setStatus(LeadStatus::Lost);
        $this->em->flush();

        $this->addFlash('warning', 'Lead als verloren markiert.');

        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($lead->getId())
            ->generateUrl());
    }
}

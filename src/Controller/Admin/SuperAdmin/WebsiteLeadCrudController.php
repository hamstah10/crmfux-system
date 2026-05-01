<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\CRM\Lead;
use App\Enum\LeadSourceModule;
use App\Enum\LeadStatus;
use App\Service\CRM\LeadPayloadHelper;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class WebsiteLeadCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly LeadPayloadHelper $payloadHelper,
        private readonly MailerInterface $mailer,
    ) {}

    public static function getEntityFqcn(): string
    {
        return Lead::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Website-Lead')
            ->setEntityLabelInPlural('Website-Leads')
            ->setPageTitle(Crud::PAGE_INDEX, 'Website-Anfragen')
            ->setPageTitle(Crud::PAGE_DETAIL, fn(Lead $l) => $l->getDisplayName())
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['firstName', 'lastName', 'companyName', 'email', 'phone', 'sourceDetail']);
    }

    public function createIndexQueryBuilder(
        SearchDto $searchDto,
        EntityDto $entityDto,
        FieldCollection $fields,
        FilterCollection $filters,
    ): QueryBuilder {
        return parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters)
            ->andWhere('entity.tenant IS NULL');
    }

    public function configureActions(Actions $actions): Actions
    {
        $markSpam = Action::new('markAsSpam', 'Als Spam markieren', 'fa fa-ban')
            ->linkToCrudAction('markAsSpam')
            ->displayIf(fn(Lead $l) => $l->getStatus() !== LeadStatus::Spam)
            ->addCssClass('btn btn-warning btn-sm');

        $markNew = Action::new('markAsNew', 'Zurück auf Neu', 'fa fa-undo')
            ->linkToCrudAction('markAsNew')
            ->displayIf(fn(Lead $l) => $l->getStatus() === LeadStatus::Spam || $l->getStatus() === LeadStatus::Lost)
            ->addCssClass('btn btn-secondary btn-sm');

        $reply = Action::new('replyToLead', 'Antwort senden', 'fa fa-reply')
            ->linkToCrudAction('replyToLead')
            ->displayIf(fn(Lead $l) => !empty($l->getEmail()))
            ->addCssClass('btn btn-primary btn-sm');

        return $actions
            ->disable(Action::NEW, Action::DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, $markSpam)
            ->add(Crud::PAGE_DETAIL, $markNew)
            ->add(Crud::PAGE_DETAIL, $reply)
            ->add(Crud::PAGE_INDEX, $markSpam)
            ->add(Crud::PAGE_INDEX, $reply);
    }

    public function configureFields(string $pageName): iterable
    {
        $moduleChoices = array_combine(
            array_map(fn(LeadSourceModule $m) => $m->label(), LeadSourceModule::cases()),
            array_map(fn(LeadSourceModule $m) => $m->value, LeadSourceModule::cases()),
        );

        // ── Index ────────────────────────────────────────────────────────────
        yield DateTimeField::new('createdAt', 'Datum')
            ->setFormat('dd.MM.yyyy HH:mm')
            ->onlyOnIndex();

        yield TextField::new('displayName', 'Name / Firma')
            ->onlyOnIndex();

        yield EmailField::new('email', 'E-Mail')
            ->onlyOnIndex();

        yield TextField::new('phone', 'Telefon')
            ->onlyOnIndex();

        yield ChoiceField::new('sourceModule', 'Modul')
            ->setChoices($moduleChoices)
            ->formatValue(fn(mixed $v) => $v instanceof LeadSourceModule ? $v->label() : ($v ? LeadSourceModule::fromStringOrUnknown((string)$v)->label() : '—'))
            ->renderAsBadges()
            ->onlyOnIndex();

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

        // ── Detail ───────────────────────────────────────────────────────────
        yield FormField::addFieldset('Kontaktdaten')->onlyOnDetail();
        yield TextField::new('displayName', 'Name / Firma')->onlyOnDetail();
        yield EmailField::new('email', 'E-Mail')->onlyOnDetail();
        yield TextField::new('phone', 'Telefon')->onlyOnDetail();
        yield DateTimeField::new('createdAt', 'Eingegangen am')
            ->setFormat('dd.MM.yyyy HH:mm:ss')
            ->onlyOnDetail();

        yield FormField::addFieldset('Anfrage')->onlyOnDetail();
        yield ChoiceField::new('sourceModule', 'Modul')
            ->setChoices($moduleChoices)
            ->formatValue(fn(mixed $v) => $v instanceof LeadSourceModule ? $v->label() : ($v ? LeadSourceModule::fromStringOrUnknown((string)$v)->label() : '—'))
            ->onlyOnDetail();
        yield TextField::new('sourceDetail', 'Quell-URL')->onlyOnDetail();
        yield TextField::new('sourceComponent', 'Formular-Komponente')->onlyOnDetail();
        yield TextField::new('notes', 'Nachricht')->onlyOnDetail();
        yield TextField::new('payloadSummary', 'Formulardetails')
            ->renderAsHtml()
            ->formatValue(fn(mixed $v, Lead $lead) => $this->payloadHelper->renderPayloadHtml($lead->getPayload(), $lead->getSourceModule()))
            ->onlyOnDetail();

        yield FormField::addFieldset('Tracking')->onlyOnDetail();
        yield TextField::new('utmSource', 'UTM Source')->onlyOnDetail();
        yield TextField::new('utmMedium', 'UTM Medium')->onlyOnDetail();
        yield TextField::new('utmCampaign', 'UTM Campaign')->onlyOnDetail();
        yield TextField::new('ipAddress', 'IP-Adresse')->onlyOnDetail();
        yield DateTimeField::new('privacyAcceptedAt', 'Datenschutz akzeptiert')->onlyOnDetail();

        yield FormField::addFieldset('Bearbeitung')->onlyOnDetail();
        yield ChoiceField::new('status', 'Status')
            ->setChoices(LeadStatus::cases())
            ->setFormTypeOption('choice_label', fn(LeadStatus $s) => $s->label())
            ->formatValue(fn(?LeadStatus $v) => $v?->label())
            ->onlyOnDetail();
        yield TextareaField::new('internalNotes', 'Interne Notizen')->onlyOnDetail();

        // ── Edit ─────────────────────────────────────────────────────────────
        yield FormField::addFieldset('Bearbeitung')->onlyOnForms();
        yield ChoiceField::new('status', 'Status')
            ->setChoices(LeadStatus::cases())
            ->setFormTypeOption('choice_label', fn(LeadStatus $s) => $s->label())
            ->setRequired(true)
            ->onlyOnForms();
        yield TextField::new('priority', 'Priorität')->onlyOnForms();
        yield TextareaField::new('notes', 'Öffentliche Notiz / Nachricht')->onlyOnForms();
        yield TextareaField::new('internalNotes', 'Interne Notizen')->onlyOnForms();
        yield TextField::new('phone', 'Telefon')->onlyOnForms();
        yield TextField::new('mobile', 'Mobil')->onlyOnForms();
    }

    #[AdminRoute(path: '/mark-as-spam', name: 'mark_as_spam')]
    public function markAsSpam(AdminContext $context): Response
    {
        /** @var Lead $lead */
        $lead = $context->getEntity()->getInstance();
        $lead->setStatus(LeadStatus::Spam);
        $this->em->flush();

        $this->addFlash('warning', 'Lead als Spam markiert.');

        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->generateUrl());
    }

    #[AdminRoute(path: '/mark-as-new', name: 'mark_as_new')]
    public function markAsNew(AdminContext $context): Response
    {
        /** @var Lead $lead */
        $lead = $context->getEntity()->getInstance();
        $lead->setStatus(LeadStatus::New);
        $this->em->flush();

        $this->addFlash('success', 'Lead auf "Neu" zurückgesetzt.');

        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($lead->getId())
            ->generateUrl());
    }

    #[AdminRoute(path: '/reply', name: 'reply_to_lead')]
    public function replyToLead(AdminContext $context, Request $request): Response
    {
        /** @var Lead $lead */
        $lead = $context->getEntity()->getInstance();

        if (!$lead->getEmail()) {
            $this->addFlash('danger', 'Für diesen Lead ist keine E-Mail-Adresse vorhanden.');
            return $this->redirectToDetail($lead);
        }

        if ($request->isMethod('POST')) {
            $subject = trim((string) $request->request->get('subject', ''));
            $message = trim((string) $request->request->get('message', ''));

            if ($subject === '' || $message === '') {
                $this->addFlash('warning', 'Bitte Betreff und Nachricht ausfüllen.');
            } else {
                try {
                    $toName = trim(($lead->getFirstName() ?? '') . ' ' . ($lead->getLastName() ?? '')) ?: ($lead->getCompanyName() ?: 'Interessent');

                    $email = (new Email())
                        ->from(new Address('noreply@tuningflow.de', 'TuningFlow SuperAdmin'))
                        ->to(new Address($lead->getEmail(), $toName))
                        ->subject($subject)
                        ->html(nl2br(htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')))
                        ->text($message);

                    $this->mailer->send($email);

                    $lead->setLastContactAt(new \DateTimeImmutable());
                    $lead->setStatus($lead->getStatus() === LeadStatus::New ? LeadStatus::Contacted : $lead->getStatus());
                    $note = sprintf("[%s] Antwort gesendet an %s\nBetreff: %s\n\n%s", (new \DateTimeImmutable())->format('d.m.Y H:i'), $lead->getEmail(), $subject, $message);
                    $lead->setInternalNotes(trim((string) $lead->getInternalNotes() . "\n\n" . $note));
                    $this->em->flush();

                    $this->addFlash('success', 'Antwort wurde erfolgreich gesendet.');
                    return $this->redirectToDetail($lead);
                } catch (\Throwable $e) {
                    $this->addFlash('danger', 'Senden fehlgeschlagen: ' . $e->getMessage());
                }
            }
        }

        return $this->render('admin/superadmin/website_lead_reply.html.twig', [
            'lead' => $lead,
            'backUrl' => $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Action::DETAIL)
                ->setEntityId($lead->getId())
                ->generateUrl(),
            'defaultSubject' => 'Re: Ihre Anfrage bei TuningFlow',
        ]);
    }

    private function redirectToDetail(Lead $lead): RedirectResponse
    {
        return $this->redirect($this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($lead->getId())
            ->generateUrl());
    }
}

<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\Core\User;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class UserCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {}

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureActions(Actions $actions): Actions
    {
        $impersonate = Action::new('impersonateUser', 'Als Nutzer anmelden', 'fa fa-user-secret')
            ->linkToCrudAction('impersonateUser')
            ->addCssClass('btn btn-warning btn-sm')
            ->displayIf(static fn (User $user): bool => !in_array(User::ROLE_SUPER_ADMIN, $user->getRoles(), true));

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, $impersonate)
            ->add(Crud::PAGE_INDEX, $impersonate);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('displayName', 'Name')->onlyOnIndex();
        yield EmailField::new('email', 'E-Mail');
        yield AssociationField::new('tenant', 'Mandant')->onlyOnIndex();
        yield ChoiceField::new('roles', 'Rollen')
            ->setChoices([
                'Superadmin'     => User::ROLE_SUPER_ADMIN,
                'Händler-Admin'  => User::ROLE_TENANT_ADMIN,
                'Händler-Nutzer' => User::ROLE_TENANT_USER,
            ])
            ->allowMultipleChoices()
            ->renderAsBadges()
            ->onlyOnIndex();
        yield BooleanField::new('isActive', 'Aktiv');
        yield DateTimeField::new('lastLoginAt', 'Letzter Login')->onlyOnIndex();

        yield FormField::addFieldset('Allgemein')->onlyOnForms();
        yield EmailField::new('email', 'E-Mail')->onlyOnForms();
        yield TextField::new('firstName', 'Vorname')->onlyOnForms();
        yield TextField::new('lastName', 'Nachname')->onlyOnForms();
        yield TextField::new('plainPassword', 'Passwort')
            ->setFormType(PasswordType::class)
            ->setFormTypeOption('empty_data', '')
            ->onlyOnForms()
            ->setRequired($pageName === 'new');

        yield FormField::addFieldset('Kontakt')->onlyOnForms();
        yield TextField::new('phone', 'Telefon')->onlyOnForms();
        yield TextField::new('mobile', 'Mobil')->onlyOnForms();
        yield TextField::new('position', 'Position')->onlyOnForms();
        yield TextField::new('avatarPath', 'Avatar-Pfad')->onlyOnForms()->setRequired(false);

        yield FormField::addFieldset('Rolle / Zugriff')->onlyOnForms();
        yield ChoiceField::new('roles', 'Rollen')
            ->setChoices([
                'Superadmin'     => User::ROLE_SUPER_ADMIN,
                'Händler-Admin'  => User::ROLE_TENANT_ADMIN,
                'Händler-Nutzer' => User::ROLE_TENANT_USER,
            ])
            ->allowMultipleChoices()
            ->renderAsBadges()
            ->onlyOnForms();
        yield AssociationField::new('tenant', 'Mandant')->setRequired(false)->onlyOnForms();
        yield BooleanField::new('isActive', 'Aktiv')->onlyOnForms();

        yield FormField::addFieldset('Einstellungen')->onlyOnForms();
        yield TextField::new('locale', 'Sprache')->onlyOnForms();
        yield TextField::new('timezone', 'Zeitzone')->onlyOnForms();

        yield FormField::addFieldset('System')->onlyOnForms();
        yield DateTimeField::new('lastLoginAt', 'Letzter Login')->onlyOnForms()->setFormTypeOption('disabled', true);
        yield DateTimeField::new('createdAt', 'Erstellt')->onlyOnForms()->setFormTypeOption('disabled', true);
        yield DateTimeField::new('updatedAt', 'Aktualisiert')->onlyOnForms()->setFormTypeOption('disabled', true);
    }

    public function persistEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        $this->hashPasswordIfSet($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        $this->hashPasswordIfSet($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    #[AdminRoute(path: '/impersonate-user', name: 'impersonate_user')]
    public function impersonateUser(AdminContext $context): Response
    {
        /** @var User|null $targetUser */
        $targetUser = $context->getEntity()->getInstance();
        if (!$targetUser instanceof User) {
            $this->addFlash('danger', 'Nutzer nicht gefunden.');
            return $this->redirect($context->getReferrer() ?: '/superadmin');
        }

        if (in_array(User::ROLE_SUPER_ADMIN, $targetUser->getRoles(), true)) {
            $this->addFlash('warning', 'Superadmin-Accounts koennen nicht uebernommen werden.');
            return $this->redirect($context->getReferrer() ?: '/superadmin');
        }

        return $this->redirectToRoute('app_dashboard_redirect', [
            '_switch_user' => $targetUser->getEmail(),
        ]);
    }

    private function hashPasswordIfSet(mixed $user): void
    {
        if (!$user instanceof User) {
            return;
        }
        $plain = $user->getPlainPassword();
        if (is_string($plain) && $plain !== '') {
            $user->setPassword($this->passwordHasher->hashPassword($user, $plain));
            $user->setPlainPassword(null);
        }
    }
}

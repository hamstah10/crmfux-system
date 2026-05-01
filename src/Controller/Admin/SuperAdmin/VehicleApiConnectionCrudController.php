<?php

namespace App\Controller\Admin\SuperAdmin;

use App\Entity\VehicleData\VehicleApiConnection;
use App\Service\Tenant\TenantContext;
use App\Service\VehicleData\VehicleApiClient;
use App\Service\VehicleData\VehicleApiCryptoService;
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
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SUPER_ADMIN')]
class VehicleApiConnectionCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly VehicleApiCryptoService $cryptoService,
        private readonly VehicleApiClient $apiClient,
        private readonly EntityManagerInterface $em,
        private readonly TenantContext $tenantContext,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return VehicleApiConnection::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('API-Verbindung')
            ->setEntityLabelInPlural('API-Verbindungen')
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $testAction = Action::new('testConnection', 'Verbindung testen', 'fa fa-plug')
            ->linkToCrudAction('testConnection')
            ->addCssClass('btn btn-outline-primary btn-sm');

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $testAction)
            ->add(Crud::PAGE_DETAIL, $testAction);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('tenant', 'Tenant');
        yield TextField::new('baseUrl', 'Base URL');
        yield TextField::new('tokenId', 'Token-ID');
        yield TextField::new('contextKey', 'Context-Key')->setRequired(false);
        yield TextField::new('poolKey', 'Pool-Key')->setRequired(false);
        yield ChoiceField::new('status', 'Status')
            ->setChoices([
                'Nicht konfiguriert' => VehicleApiConnection::STATUS_NOT_CONFIGURED,
                'Verbunden' => VehicleApiConnection::STATUS_CONNECTED,
                'Fehler' => VehicleApiConnection::STATUS_ERROR,
                'Deaktiviert' => VehicleApiConnection::STATUS_DISABLED,
            ])
            ->renderAsBadges();
        yield BooleanField::new('isActive', 'Aktiv');
        yield DateTimeField::new('lastSuccessAt', 'Letzter Erfolg')->onlyOnIndex();
        yield DateTimeField::new('lastErrorAt', 'Letzter Fehler')->onlyOnIndex();

        yield FormField::addFieldset('Sicherheit')->onlyOnForms();
        yield TextField::new('apiTokenEncrypted', 'API Token (neu)')
            ->setFormType(PasswordType::class)
            ->setRequired($pageName === Crud::PAGE_NEW)
            ->setHelp('Wird verschlüsselt gespeichert und nie im Klartext angezeigt.')
            ->onlyOnForms();

        yield DateTimeField::new('lastSuccessAt', 'Letzter Erfolg')->onlyOnDetail();
        yield DateTimeField::new('lastErrorAt', 'Letzter Fehler')->onlyOnDetail();
        yield TextField::new('lastErrorMessage', 'Fehlermeldung')->onlyOnDetail();
    }

    public function persistEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof VehicleApiConnection) {
            $this->encryptTokenIfProvided($entityInstance, true);
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof VehicleApiConnection) {
            $this->encryptTokenIfProvided($entityInstance, false);
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    #[AdminRoute(path: '/test-connection', name: 'test_connection')]
    public function testConnection(AdminContext $context): Response
    {
        /** @var VehicleApiConnection $connection */
        $connection = $context->getEntity()->getInstance();

        $ok = $this->apiClient->testConnection($connection->getTenant());
        if ($ok) {
            $connection->setStatus(VehicleApiConnection::STATUS_CONNECTED);
            $connection->setLastSuccessAt(new \DateTimeImmutable());
            $connection->setLastErrorMessage(null);
            $this->addFlash('success', 'Verbindung erfolgreich getestet.');
        } else {
            $connection->setStatus(VehicleApiConnection::STATUS_ERROR);
            $connection->setLastErrorAt(new \DateTimeImmutable());
            $this->addFlash('danger', 'Verbindungstest fehlgeschlagen: ' . ($connection->getLastErrorMessage() ?? 'Unbekannter Fehler'));
        }

        $this->em->flush();

        return $this->redirectToRoute('superadmin__vehicle_api_connection_index');
    }

    private function encryptTokenIfProvided(VehicleApiConnection $connection, bool $isNew): void
    {
        $provided = trim((string) $connection->getApiTokenEncrypted());

        if ($provided === '') {
            if ($isNew) {
                $connection->setApiTokenEncrypted(null);
            } else {
                $uow = $this->em->getUnitOfWork();
                $originalData = $uow->getOriginalEntityData($connection);
                if (array_key_exists('apiTokenEncrypted', $originalData)) {
                    /** @var string|null $originalToken */
                    $originalToken = $originalData['apiTokenEncrypted'];
                    $connection->setApiTokenEncrypted($originalToken);
                }
            }
            return;
        }

        $connection->setApiTokenEncrypted($this->cryptoService->encrypt($provided));
    }
}

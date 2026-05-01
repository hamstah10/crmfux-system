<?php

namespace App\DataFixtures;

use App\Entity\Catalog\CatalogItem;
use App\Entity\Catalog\CatalogMedia;
use App\Entity\Communication\AutomationJob;
use App\Entity\Communication\AutomationRule;
use App\Entity\Communication\EmailTemplate;
use App\Entity\Core\Module;
use App\Entity\Core\Tenant;
use App\Entity\Core\TenantModule;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class CatalogCommunicationDemoFixtures extends Fixture implements FixtureGroupInterface
{
    public static function getGroups(): array
    {
        return ['demo', 'demo_catalog_communication'];
    }

    public function load(ObjectManager $manager): void
    {
        /** @var Tenant|null $tenant */
        $tenant = $manager->getRepository(Tenant::class)->findOneBy(['slug' => 'demo']);
        if (!$tenant instanceof Tenant) {
            return;
        }

        $this->ensureTenantModuleEnabled($manager, $tenant, 'catalog');
        $this->ensureTenantModuleEnabled($manager, $tenant, 'communication');

        $this->seedCatalogMedia($manager, $tenant);
        $templateMap = $this->seedEmailTemplates($manager, $tenant);
        $ruleMap = $this->seedAutomationRules($manager, $tenant, $templateMap);
        $this->seedAutomationJobs($manager, $tenant, $ruleMap);

        $manager->flush();
    }

    private function ensureTenantModuleEnabled(ObjectManager $manager, Tenant $tenant, string $moduleKey): void
    {
        /** @var Module|null $module */
        $module = $manager->getRepository(Module::class)->findOneBy(['key' => $moduleKey]);
        if (!$module instanceof Module) {
            return;
        }

        /** @var TenantModule|null $tenantModule */
        $tenantModule = $manager->getRepository(TenantModule::class)->findOneBy([
            'tenant' => $tenant,
            'module' => $module,
        ]);

        if (!$tenantModule instanceof TenantModule) {
            $tenantModule = new TenantModule();
            $tenantModule->setTenant($tenant);
            $tenantModule->setModule($module);
            $tenantModule->setIsEnabled(true);
            $manager->persist($tenantModule);
            return;
        }

        if (!$tenantModule->isEnabled()) {
            $tenantModule->setIsEnabled(true);
        }
    }

    private function seedCatalogMedia(ObjectManager $manager, Tenant $tenant): void
    {
        $itemsBySlug = [];
        /** @var CatalogItem[] $items */
        $items = $manager->getRepository(CatalogItem::class)->findBy(['tenant' => $tenant]);
        foreach ($items as $item) {
            $itemsBySlug[$item->getSlug() ?? ''] = $item;
        }

        $rows = [
            [
                'slug' => 'stage-1-optimierung',
                'type' => CatalogMedia::TYPE_IMAGE,
                'title' => 'Stage 1 Hero',
                'filename' => 'stage1-hero.jpg',
                'mime' => 'image/jpeg',
                'size' => 582144,
                'public' => true,
            ],
            [
                'slug' => 'stage-1-optimierung',
                'type' => CatalogMedia::TYPE_PDF,
                'title' => 'Leistungsdatenblatt Stage 1',
                'filename' => 'stage1-datenblatt.pdf',
                'mime' => 'application/pdf',
                'size' => 241223,
                'public' => false,
            ],
            [
                'slug' => 'dsg-optimierung',
                'type' => CatalogMedia::TYPE_IMAGE,
                'title' => 'DSG Optimierung',
                'filename' => 'dsg-cover.webp',
                'mime' => 'image/webp',
                'size' => 312885,
                'public' => true,
            ],
            [
                'slug' => 'dyno-messung-vorher-nachher',
                'type' => CatalogMedia::TYPE_VIDEO,
                'title' => 'Dyno Messung Beispiel',
                'filename' => 'dyno-run.mp4',
                'mime' => 'video/mp4',
                'size' => 83341233,
                'public' => true,
            ],
            [
                'slug' => 'express-termin',
                'type' => CatalogMedia::TYPE_DOCUMENT,
                'title' => 'Express-Hinweise',
                'filename' => 'express-hinweise.pdf',
                'mime' => 'application/pdf',
                'size' => 97444,
                'public' => false,
            ],
            [
                'slug' => 'stage-2-optimierung',
                'type' => CatalogMedia::TYPE_IMAGE,
                'title' => 'Stage 2 Header',
                'filename' => 'stage2-header.jpg',
                'mime' => 'image/jpeg',
                'size' => 671221,
                'public' => true,
            ],
            [
                'slug' => 'eco-tuning',
                'type' => CatalogMedia::TYPE_IMAGE,
                'title' => 'Eco Tuning Visual',
                'filename' => 'eco-tuning.jpg',
                'mime' => 'image/jpeg',
                'size' => 401120,
                'public' => true,
            ],
            [
                'slug' => 'vmax-aufhebung',
                'type' => CatalogMedia::TYPE_IMAGE,
                'title' => 'Vmax Aufhebung',
                'filename' => 'vmax-cover.jpg',
                'mime' => 'image/jpeg',
                'size' => 332120,
                'public' => true,
            ],
            [
                'slug' => 'diagnose-softwarecheck',
                'type' => CatalogMedia::TYPE_IMAGE,
                'title' => 'Diagnose Service',
                'filename' => 'diagnose-service.jpg',
                'mime' => 'image/jpeg',
                'size' => 289455,
                'public' => true,
            ],
        ];

        foreach ($rows as $index => $row) {
            $item = $itemsBySlug[$row['slug']] ?? null;
            if (!$item instanceof CatalogItem || !$item->getId()) {
                continue;
            }

            $storedFilename = $row['filename'];
            $storagePath = sprintf('var/uploads/catalog/%s/%d/%s', $tenant->getId()->toRfc4122(), $item->getId(), $storedFilename);
            $publicUrl = $row['public'] ? sprintf('/uploads/catalog/%s/%s', $tenant->getSlug(), $storedFilename) : null;

            /** @var CatalogMedia|null $media */
            $media = $manager->getRepository(CatalogMedia::class)->findOneBy([
                'tenant' => $tenant,
                'catalogItem' => $item,
                'storedFilename' => $storedFilename,
            ]);

            if (!$media instanceof CatalogMedia) {
                $media = new CatalogMedia();
                $media->setTenant($tenant);
                $media->setCatalogItem($item);
                $media->setStoredFilename($storedFilename);
                $manager->persist($media);
            }

            $media->setType($row['type']);
            $media->setTitle($row['title']);
            $media->setDescription('Demo-Medium fuer Produktdarstellung und Angebotserstellung.');
            $media->setOriginalFilename($row['filename']);
            $media->setStoragePath($storagePath);
            $media->setPublicUrl($publicUrl);
            $media->setMimeType($row['mime']);
            $media->setFileSize($row['size']);
            $media->setSortOrder($index + 1);
            $media->setIsPrimary($index === 0);

            if ($row['type'] === CatalogMedia::TYPE_IMAGE) {
                $gallery = $item->getGallery() ?? [];
                if (!in_array($publicUrl ?? $storagePath, $gallery, true)) {
                    $gallery[] = $publicUrl ?? $storagePath;
                    $item->setGallery($gallery);
                }
                if ($item->getMainImage() === null) {
                    $item->setMainImage($publicUrl ?? $storagePath);
                }
            } elseif ($row['type'] === CatalogMedia::TYPE_VIDEO) {
                $videos = $item->getVideos() ?? [];
                if (!in_array($publicUrl ?? $storagePath, $videos, true)) {
                    $videos[] = $publicUrl ?? $storagePath;
                    $item->setVideos($videos);
                }
            } else {
                $documents = $item->getDocuments() ?? [];
                if (!in_array($storagePath, $documents, true)) {
                    $documents[] = $storagePath;
                    $item->setDocuments($documents);
                }
            }
        }

        $this->syncCatalogItemMediaFields($manager, $tenant, $itemsBySlug);
    }

    private function syncCatalogItemMediaFields(ObjectManager $manager, Tenant $tenant, array $itemsBySlug): void
    {
        foreach ($itemsBySlug as $item) {
            if (!$item instanceof CatalogItem) {
                continue;
            }

            /** @var CatalogMedia[] $mediaRows */
            $mediaRows = $manager->getRepository(CatalogMedia::class)->findBy([
                'tenant' => $tenant,
                'catalogItem' => $item,
            ], ['sortOrder' => 'ASC', 'id' => 'ASC']);

            $mainImage = null;
            $gallery = [];
            $videos = [];
            $documents = [];

            foreach ($mediaRows as $media) {
                $url = $media->getPublicUrl() ?? $media->getStoragePath();

                if ($media->getType() === CatalogMedia::TYPE_IMAGE) {
                    $gallery[] = $url;
                    if ($mainImage === null) {
                        $mainImage = $url;
                    }
                    continue;
                }

                if ($media->getType() === CatalogMedia::TYPE_VIDEO) {
                    $videos[] = $url;
                    continue;
                }

                $documents[] = $media->getStoragePath();
            }

            $item->setMainImage($mainImage);
            $item->setGallery($gallery !== [] ? array_values(array_unique($gallery)) : null);
            $item->setVideos($videos !== [] ? array_values(array_unique($videos)) : null);
            $item->setDocuments($documents !== [] ? array_values(array_unique($documents)) : null);
        }
    }

    private function seedEmailTemplates(ObjectManager $manager, Tenant $tenant): array
    {
        $templates = [
            [
                'key' => EmailTemplate::KEY_LEAD_RECEIVED,
                'name' => 'Lead Eingang',
                'subject' => 'Danke fuer deine Anfrage bei {{tenant_name}}',
                'body' => "Hallo {{customer_name}},\n\nvielen Dank fuer deine Anfrage zu {{service_name}}. Wir melden uns kurzfristig mit einem passenden Angebot.\n\nViele Gruesse\n{{tenant_name}}",
                'vars' => ['tenant_name', 'customer_name', 'service_name'],
            ],
            [
                'key' => EmailTemplate::KEY_LEAD_FOLLOW_UP,
                'name' => 'Lead Nachfassen',
                'subject' => 'Kurze Rueckfrage zu deiner Tuning-Anfrage',
                'body' => "Hallo {{customer_name}},\n\nwir wollten kurz nachfassen, ob du noch Fragen zu deinem Fahrzeug {{vehicle_name}} hast.\n\nViele Gruesse\n{{tenant_name}}",
                'vars' => ['tenant_name', 'customer_name', 'vehicle_name'],
            ],
            [
                'key' => EmailTemplate::KEY_QUOTE_SENT,
                'name' => 'Angebot versendet',
                'subject' => 'Dein Angebot {{quote_number}} ist bereit',
                'body' => "Hallo {{customer_name}},\n\ndein Angebot {{quote_number}} wurde erstellt. Gesamtbetrag: {{quote_total}}.\n\nLink: {{quote_url}}",
                'vars' => ['customer_name', 'quote_number', 'quote_total', 'quote_url'],
            ],
            [
                'key' => EmailTemplate::KEY_QUOTE_REMINDER,
                'name' => 'Angebot Erinnerung',
                'subject' => 'Erinnerung: Angebot {{quote_number}}',
                'body' => "Hallo {{customer_name}},\n\ndein Angebot ist noch gueltig bis {{quote_valid_until}}.\n\nViele Gruesse\n{{tenant_name}}",
                'vars' => ['customer_name', 'quote_number', 'quote_valid_until', 'tenant_name'],
            ],
            [
                'key' => EmailTemplate::KEY_APPOINTMENT_CONFIRMATION,
                'name' => 'Terminbestaetigung',
                'subject' => 'Termin bestaetigt: {{appointment_date}}',
                'body' => "Hallo {{customer_name}},\n\ndein Termin wurde bestaetigt.\nDatum: {{appointment_date}}\nOrt: {{appointment_location}}",
                'vars' => ['customer_name', 'appointment_date', 'appointment_location'],
            ],
            [
                'key' => EmailTemplate::KEY_APPOINTMENT_REMINDER,
                'name' => 'Terminerinnerung',
                'subject' => 'Erinnerung: Dein Termin bei {{tenant_name}}',
                'body' => "Hallo {{customer_name}},\n\nErinnerung an deinen Termin am {{appointment_date}}.\n\nBis bald!",
                'vars' => ['tenant_name', 'customer_name', 'appointment_date'],
            ],
            [
                'key' => EmailTemplate::KEY_ORDER_COMPLETED,
                'name' => 'Auftrag abgeschlossen',
                'subject' => 'Dein Auftrag {{order_number}} ist abgeschlossen',
                'body' => "Hallo {{customer_name}},\n\ndein Auftrag {{order_number}} wurde abgeschlossen. Dein Fahrzeug ist abholbereit.",
                'vars' => ['customer_name', 'order_number'],
            ],
            [
                'key' => EmailTemplate::KEY_INVOICE_CREATED,
                'name' => 'Rechnung erstellt',
                'subject' => 'Rechnung {{invoice_number}} von {{tenant_name}}',
                'body' => "Hallo {{customer_name}},\n\nanbei deine Rechnung {{invoice_number}} ueber {{invoice_total}}.",
                'vars' => ['tenant_name', 'customer_name', 'invoice_number', 'invoice_total'],
            ],
            [
                'key' => EmailTemplate::KEY_INVOICE_PAYMENT_REMINDER,
                'name' => 'Zahlungserinnerung',
                'subject' => 'Erinnerung zu Rechnung {{invoice_number}}',
                'body' => "Hallo {{customer_name}},\n\ndeine Rechnung {{invoice_number}} ist bald faellig ({{invoice_due_date}}).",
                'vars' => ['customer_name', 'invoice_number', 'invoice_due_date'],
            ],
            [
                'key' => EmailTemplate::KEY_INVOICE_OVERDUE,
                'name' => 'Rechnung ueberfaellig',
                'subject' => 'Rechnung {{invoice_number}} ist ueberfaellig',
                'body' => "Hallo {{customer_name}},\n\nleider ist die Rechnung {{invoice_number}} noch offen. Bitte pruefe den Zahlungseingang.",
                'vars' => ['customer_name', 'invoice_number'],
            ],
        ];

        $map = [];
        foreach ($templates as $row) {
            /** @var EmailTemplate|null $template */
            $template = $manager->getRepository(EmailTemplate::class)->findOneBy([
                'tenant' => $tenant,
                'key' => $row['key'],
            ]);

            if (!$template instanceof EmailTemplate) {
                $template = new EmailTemplate();
                $template->setTenant($tenant);
                $template->setKey($row['key']);
                $manager->persist($template);
            }

            $template->setName($row['name']);
            $template->setSubject($row['subject']);
            $template->setBody($row['body']);
            $template->setIsSystemTemplate(false);
            $template->setIsActive(true);
            $template->setAvailableVariables($row['vars']);

            $map[$row['key']] = $template;
        }

        return $map;
    }

    private function seedAutomationRules(ObjectManager $manager, Tenant $tenant, array $templateMap): array
    {
        $rules = [
            [
                'name' => 'Lead Eingang bestaetigen',
                'trigger' => AutomationRule::TRIGGER_LEAD_CREATED,
                'delay' => 5,
                'channel' => 'email',
                'template' => EmailTemplate::KEY_LEAD_RECEIVED,
                'conditions' => ['leadStatus' => ['new', 'qualified']],
            ],
            [
                'name' => 'Lead Follow-Up nach 48h',
                'trigger' => AutomationRule::TRIGGER_LEAD_CREATED,
                'delay' => 2880,
                'channel' => 'email',
                'template' => EmailTemplate::KEY_LEAD_FOLLOW_UP,
                'conditions' => ['leadStatus' => ['new']],
            ],
            [
                'name' => 'Angebot Versandbestaetigung',
                'trigger' => AutomationRule::TRIGGER_QUOTE_SENT,
                'delay' => 0,
                'channel' => 'email',
                'template' => EmailTemplate::KEY_QUOTE_SENT,
                'conditions' => null,
            ],
            [
                'name' => 'Angebot Erinnerung nach 3 Tagen',
                'trigger' => AutomationRule::TRIGGER_QUOTE_NOT_ACCEPTED,
                'delay' => 4320,
                'channel' => 'email',
                'template' => EmailTemplate::KEY_QUOTE_REMINDER,
                'conditions' => ['quoteStatus' => ['sent']],
            ],
            [
                'name' => 'Terminerinnerung 24h vorher',
                'trigger' => AutomationRule::TRIGGER_APPOINTMENT_BEFORE,
                'delay' => null,
                'channel' => 'email',
                'template' => EmailTemplate::KEY_APPOINTMENT_REMINDER,
                'conditions' => ['hoursBefore' => 24],
            ],
            [
                'name' => 'Rechnung sofort senden',
                'trigger' => AutomationRule::TRIGGER_INVOICE_CREATED,
                'delay' => 0,
                'channel' => 'email',
                'template' => EmailTemplate::KEY_INVOICE_CREATED,
                'conditions' => null,
            ],
            [
                'name' => 'Zahlungserinnerung 2 Tage vor Faelligkeit',
                'trigger' => AutomationRule::TRIGGER_INVOICE_DUE_SOON,
                'delay' => null,
                'channel' => 'email',
                'template' => EmailTemplate::KEY_INVOICE_PAYMENT_REMINDER,
                'conditions' => ['daysBeforeDue' => 2],
            ],
            [
                'name' => 'Ueberfaellige Rechnung erinnern',
                'trigger' => AutomationRule::TRIGGER_INVOICE_OVERDUE,
                'delay' => 0,
                'channel' => 'email',
                'template' => EmailTemplate::KEY_INVOICE_OVERDUE,
                'conditions' => ['daysOverdue' => 1],
            ],
        ];

        $map = [];
        foreach ($rules as $row) {
            /** @var AutomationRule|null $rule */
            $rule = $manager->getRepository(AutomationRule::class)->findOneBy([
                'tenant' => $tenant,
                'name' => $row['name'],
            ]);

            if (!$rule instanceof AutomationRule) {
                $rule = new AutomationRule();
                $rule->setTenant($tenant);
                $rule->setName($row['name']);
                $manager->persist($rule);
            }

            $rule->setTriggerKey($row['trigger']);
            $rule->setDelayMinutes($row['delay']);
            $rule->setChannel($row['channel']);
            $rule->setTemplate($templateMap[$row['template']] ?? null);
            $rule->setIsActive(true);
            $rule->setConditionsJson($row['conditions']);

            $map[$row['name']] = $rule;
        }

        return $map;
    }

    private function seedAutomationJobs(ObjectManager $manager, Tenant $tenant, array $ruleMap): void
    {
        $existing = (int) $manager->createQueryBuilder()
            ->select('COUNT(j.id)')
            ->from(AutomationJob::class, 'j')
            ->where('IDENTITY(j.tenant) = :tenant')
            ->andWhere('j.payloadJson LIKE :marker')
            ->setParameter('tenant', $tenant->getId()->toBinary(), \Doctrine\DBAL\ParameterType::BINARY)
            ->setParameter('marker', '%demo_catalog_communication%')
            ->getQuery()
            ->getSingleScalarResult();

        if ($existing >= 4) {
            return;
        }

        $rows = [
            [
                'rule' => 'Lead Eingang bestaetigen',
                'status' => AutomationJob::STATUS_DONE,
                'scheduledAt' => new \DateTimeImmutable('-2 days'),
                'executedAt' => new \DateTimeImmutable('-2 days +5 minutes'),
                'entityType' => 'lead',
                'entityId' => 1,
                'error' => null,
            ],
            [
                'rule' => 'Angebot Versandbestaetigung',
                'status' => AutomationJob::STATUS_DONE,
                'scheduledAt' => new \DateTimeImmutable('-1 day'),
                'executedAt' => new \DateTimeImmutable('-1 day +2 minutes'),
                'entityType' => 'quote',
                'entityId' => 2,
                'error' => null,
            ],
            [
                'rule' => 'Ueberfaellige Rechnung erinnern',
                'status' => AutomationJob::STATUS_FAILED,
                'scheduledAt' => new \DateTimeImmutable('-4 hours'),
                'executedAt' => new \DateTimeImmutable('-4 hours +1 minutes'),
                'entityType' => 'invoice',
                'entityId' => 3,
                'error' => 'SMTP temporary failure',
            ],
            [
                'rule' => 'Terminerinnerung 24h vorher',
                'status' => AutomationJob::STATUS_PENDING,
                'scheduledAt' => new \DateTimeImmutable('+6 hours'),
                'executedAt' => null,
                'entityType' => 'appointment',
                'entityId' => 4,
                'error' => null,
            ],
        ];

        foreach ($rows as $row) {
            $job = new AutomationJob();
            $job->setTenant($tenant);
            $job->setRule($ruleMap[$row['rule']] ?? null);
            $job->setEntityType($row['entityType']);
            $job->setEntityId($row['entityId']);
            $job->setScheduledAt($row['scheduledAt']);
            $job->setExecutedAt($row['executedAt']);
            $job->setStatus($row['status']);
            $job->setErrorMessage($row['error']);
            $job->setPayloadJson([
                'seed' => true,
                'source' => 'demo_catalog_communication',
                'rule_name' => $row['rule'],
            ]);
            $manager->persist($job);
        }
    }
}

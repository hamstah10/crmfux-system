<?php

namespace App\Service\CRM;

use App\Entity\Core\ActivityLog;
use App\Entity\CRM\Lead;
use App\Enum\LeadSourceModule;
use App\Enum\LeadStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

class WebsiteLeadService
{
    private const MIN_SUBMIT_SECONDS = 3;
    private const MAX_SUBMISSIONS_PER_HOUR = 10;

    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    /**
     * Creates a Lead from a website form submission.
     * Returns ['lead' => Lead] on success or throws \InvalidArgumentException on validation failure.
     */
    public function createFromWebsiteSubmission(array $data, Request $request): Lead
    {
        $this->validate($data);

        $lead = new Lead();
        $lead->setStatus(LeadStatus::New);
        $lead->setSource('website');

        // Contact
        $name = trim($data['name'] ?? '');
        $parts = explode(' ', $name, 2);
        $lead->setFirstName($parts[0] ?? null);
        $lead->setLastName($parts[1] ?? null);
        $lead->setCompanyName(trim($data['firma'] ?? '') ?: null);
        $lead->setEmail(trim($data['email'] ?? '') ?: null);
        $lead->setPhone(trim($data['telefon'] ?? '') ?: null);

        // Source
        $sourceModule = LeadSourceModule::fromStringOrUnknown($data['sourceModule'] ?? '');
        $lead->setSourceModule($sourceModule);
        $lead->setSourceDetail(trim($data['sourceUrl'] ?? '') ?: null);
        $lead->setSourceComponent(trim($data['sourceComponent'] ?? '') ?: null);
        $lead->setReferrerUrl($request->headers->get('Referer'));

        // Message
        if (!empty($data['message'])) {
            $lead->setNotes(trim($data['message']));
        }

        // Payload
        if (!empty($data['payload']) && is_array($data['payload'])) {
            $lead->setPayload($data['payload']);
            $this->mapPayloadToLeadFields($lead, $data['payload']);
        }

        // UTM
        $lead->setUtmSource($data['utmSource'] ?? null);
        $lead->setUtmMedium($data['utmMedium'] ?? null);
        $lead->setUtmCampaign($data['utmCampaign'] ?? null);
        $lead->setUtmTerm($data['utmTerm'] ?? null);
        $lead->setUtmContent($data['utmContent'] ?? null);

        // Technical
        $lead->setIpAddress($request->getClientIp());
        $lead->setUserAgent($request->headers->get('User-Agent'));

        // Privacy
        $lead->setPrivacyAccepted((bool)($data['privacyAccepted'] ?? false));
        if ($lead->isPrivacyAccepted()) {
            $lead->setPrivacyAcceptedAt(new \DateTimeImmutable());
        }

        $this->em->persist($lead);
        $this->em->flush();

        $this->logActivity($lead);

        return $lead;
    }

    public function isRateLimited(Request $request): bool
    {
        $ip = $request->getClientIp() ?? 'unknown';
        $since = new \DateTimeImmutable('-1 hour');

        $count = $this->em->createQueryBuilder()
            ->select('COUNT(l.id)')
            ->from(Lead::class, 'l')
            ->andWhere('l.ipAddress = :ip')
            ->andWhere('l.source = :src')
            ->andWhere('l.createdAt >= :since')
            ->setParameter('ip', $ip)
            ->setParameter('src', 'website')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();

        return (int)$count >= self::MAX_SUBMISSIONS_PER_HOUR;
    }

    private function validate(array $data): void
    {
        $name  = trim($data['name'] ?? '');
        $firma = trim($data['firma'] ?? '');
        $email = trim($data['email'] ?? '');

        if ($name === '') {
            throw new \InvalidArgumentException('Bitte gib deinen Namen an.');
        }
        if ($firma === '') {
            throw new \InvalidArgumentException('Bitte gib deinen Firmennamen an.');
        }
        if ($email === '') {
            throw new \InvalidArgumentException('Bitte gib deine E-Mail-Adresse an.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Bitte gib eine gültige E-Mail-Adresse ein.');
        }
        if (empty($data['privacyAccepted'])) {
            throw new \InvalidArgumentException('Bitte stimme den Datenschutzbestimmungen zu.');
        }
        if (empty($data['sourceModule'])) {
            throw new \InvalidArgumentException('Ungültige Anfrage: sourceModule fehlt.');
        }
    }

    private function mapPayloadToLeadFields(Lead $lead, array $payload): void
    {
        $vehicle = $payload['vehicle'] ?? null;
        if (is_array($vehicle)) {
            $lead->setVehicleMake($vehicle['brand'] ?? null);
            $lead->setVehicleModel($vehicle['model'] ?? null);
            $lead->setRequestedStage($vehicle['stage'] ?? null);
            if (!empty($vehicle['stockHp'])) $lead->setStockHp((int)$vehicle['stockHp']);
            if (!empty($vehicle['stockNm'])) $lead->setStockNm((int)$vehicle['stockNm']);
            if (!empty($vehicle['tunedHp'])) $lead->setTunedHp((int)$vehicle['tunedHp']);
            if (!empty($vehicle['tunedNm'])) $lead->setTunedNm((int)$vehicle['tunedNm']);
        }

        $pricing = $payload['pricing'] ?? null;
        if (is_array($pricing) && !empty($pricing['selectedPackage'])) {
            $lead->setRequestedService($pricing['selectedPackage']);
        }
    }

    private function logActivity(Lead $lead): void
    {
        try {
            $log = new ActivityLog();
            $log->setTenant($lead->getTenant());
            $log->setAction('lead.created_from_website');
            $log->setEntityType('Lead');
            $log->setEntityId((string)$lead->getId());
            $log->setContext([
                'source_module' => $lead->getSourceModule()?->value,
                'source_url'    => $lead->getSourceDetail(),
            ]);
            $this->em->persist($log);
            $this->em->flush();
        } catch (\Throwable) {}
    }
}

<?php

namespace App\Service\Widget;

use App\Entity\Core\Tenant;
use App\Entity\Widget\WidgetConfig;
use App\Service\Tenant\TenantModuleChecker;
use Doctrine\ORM\EntityManagerInterface;

class WidgetConfigService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TenantModuleChecker $moduleChecker,
    ) {}

    public function getActiveConfigForTenant(Tenant $tenant): ?WidgetConfig
    {
        if (!$this->moduleChecker->hasModule($tenant, 'website_widget')) {
            return null;
        }

        return $this->em->getRepository(WidgetConfig::class)->findOneBy([
            'tenant'   => $tenant,
            'isActive' => true,
        ]);
    }

    public function getOrCreateConfigForTenant(Tenant $tenant): WidgetConfig
    {
        $config = $this->em->getRepository(WidgetConfig::class)->findOneBy(['tenant' => $tenant]);

        if (!$config instanceof WidgetConfig) {
            $config = new WidgetConfig();
            $config->setTenant($tenant);
            $config->setTitle($tenant->getName() . ' Chiptuning Konfigurator');
            $this->em->persist($config);
            $this->em->flush();
        }

        return $config;
    }

    /**
     * Returns only the fields safe for public consumption (no internal data).
     */
    public function getPublicConfig(WidgetConfig $config): array
    {
        return [
            'title'                => $config->getTitle(),
            'subtitle'             => $config->getSubtitle(),
            'buttonText'           => $config->getButtonText(),
            'successTitle'         => $config->getSuccessTitle() ?? 'Anfrage gesendet!',
            'successMessage'       => $config->getSuccessMessage() ?? 'Vielen Dank! Wir melden uns in Kürze bei Ihnen.',
            'primaryColor'         => $config->getPrimaryColor() ?? '#e8472a',
            'secondaryColor'       => $config->getSecondaryColor() ?? '#1a1a2e',
            'backgroundColor'      => $config->getBackgroundColor() ?? '#ffffff',
            'textColor'            => $config->getTextColor() ?? '#1a1a1a',
            'logoPath'             => $config->getLogoPath(),
            'layoutVariant'        => $config->getLayoutVariant(),
            'collectPhone'         => $config->isCollectPhone(),
            'collectEmail'         => $config->isCollectEmail(),
            'collectVin'           => $config->isCollectVin(),
            'collectLicensePlate'  => $config->isCollectLicensePlate(),
            'collectMileage'       => $config->isCollectMileage(),
            'requirePhone'         => $config->isRequirePhone(),
            'requireEmail'         => $config->isRequireEmail(),
            'requirePrivacyConsent'=> $config->isRequirePrivacyConsent(),
            'privacyText'          => $config->getPrivacyText(),
            'privacyUrl'           => $config->getPrivacyUrl(),
            'trackingEnabled'      => $config->isTrackingEnabled(),
        ];
    }

    public function isDomainAllowed(WidgetConfig $config, ?string $origin): bool
    {
        $allowed = $config->getAllowedDomains();

        if (empty($allowed)) {
            return true;
        }

        if ($origin === null) {
            return false;
        }

        $host = parse_url($origin, PHP_URL_HOST) ?? $origin;

        foreach ($allowed as $domain) {
            $domain = strtolower(trim($domain));
            if ($domain === '') continue;

            // Support wildcard subdomains: *.example.com
            if (str_starts_with($domain, '*.')) {
                $parent = substr($domain, 2);
                if (str_ends_with(strtolower($host), '.' . $parent) || strtolower($host) === $parent) {
                    return true;
                }
            } elseif (strtolower($host) === $domain) {
                return true;
            }
        }

        return false;
    }
}

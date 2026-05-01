<?php

namespace App\Service\I18n;

use App\Entity\Core\SystemLanguage;
use App\Entity\Core\Tenant;
use App\Entity\Core\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

class LocaleResolverService
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /** @return string[] */
    public function getSupportedLocales(): array
    {
        $rows = $this->em->getRepository(SystemLanguage::class)->findBy(['isActive' => true], ['sortOrder' => 'ASC']);
        $codes = [];
        foreach ($rows as $row) {
            if (!$row instanceof SystemLanguage) {
                continue;
            }
            $codes[] = $this->normalizeLocale($row->getCode());
        }

        $codes = array_values(array_unique(array_filter($codes)));
        return $codes !== [] ? $codes : ['de', 'en'];
    }

    public function getSystemDefaultLocale(): string
    {
        $default = $this->em->getRepository(SystemLanguage::class)->findOneBy(['isDefault' => true]);
        if ($default instanceof SystemLanguage) {
            return $this->normalizeLocale($default->getCode());
        }

        return 'de';
    }

    public function resolveRequestLocale(Request $request, ?User $user = null, ?Tenant $tenant = null): string
    {
        $supported = $this->getSupportedLocales();
        $systemDefault = $this->getSystemDefaultLocale();

        $queryLocale = $this->normalizeLocale((string) $request->query->get('locale', ''));
        if ($queryLocale !== '' && in_array($queryLocale, $supported, true) && $this->isTenantLocaleAllowed($tenant, $queryLocale)) {
            return $queryLocale;
        }

        $userLocale = $this->normalizeLocale($user?->getLocale() ?? '');
        if ($userLocale !== '' && in_array($userLocale, $supported, true) && $this->isTenantLocaleAllowed($tenant, $userLocale)) {
            return $userLocale;
        }

        $tenantDefault = $this->normalizeLocale($tenant?->getDefaultLocale() ?? '');
        if ($tenantDefault !== '' && in_array($tenantDefault, $supported, true)) {
            return $tenantDefault;
        }

        $tenantFallback = $this->normalizeLocale($tenant?->getFallbackLocale() ?? '');
        if ($tenantFallback !== '' && in_array($tenantFallback, $supported, true)) {
            return $tenantFallback;
        }

        $preferred = $request->getPreferredLanguage($supported);
        if (is_string($preferred) && $preferred !== '') {
            return $this->normalizeLocale($preferred);
        }

        return $systemDefault;
    }

    public function normalizeLocale(string $locale): string
    {
        $value = strtolower(trim($locale));
        if ($value === '') {
            return '';
        }

        if (str_contains($value, '-')) {
            $value = explode('-', $value)[0];
        } elseif (str_contains($value, '_')) {
            $value = explode('_', $value)[0];
        }

        return substr($value, 0, 5);
    }

    private function isTenantLocaleAllowed(?Tenant $tenant, string $locale): bool
    {
        if (!$tenant instanceof Tenant) {
            return true;
        }

        $enabled = array_map(fn(string $v): string => $this->normalizeLocale($v), $tenant->getEnabledLocales());
        return $enabled === [] || in_array($locale, $enabled, true);
    }
}


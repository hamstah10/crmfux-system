<?php

namespace App\Service\I18n;

use App\Entity\Core\SystemLanguage;
use Doctrine\ORM\EntityManagerInterface;

class LanguageOptionsService
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /** @return array<string, string> */
    public function getLocaleChoices(bool $activeOnly = true): array
    {
        $criteria = $activeOnly ? ['isActive' => true] : [];
        $languages = $this->em->getRepository(SystemLanguage::class)->findBy($criteria, ['sortOrder' => 'ASC', 'name' => 'ASC']);

        $choices = [];
        foreach ($languages as $language) {
            if (!$language instanceof SystemLanguage) {
                continue;
            }
            $label = $language->getNativeName()
                ? sprintf('%s (%s)', $language->getNativeName(), $language->getCode())
                : sprintf('%s (%s)', $language->getName(), $language->getCode());
            $choices[$label] = $language->getCode();
        }

        if ($choices === []) {
            return [
                'Deutsch (de)' => 'de',
                'Englisch (en)' => 'en',
            ];
        }

        return $choices;
    }
}


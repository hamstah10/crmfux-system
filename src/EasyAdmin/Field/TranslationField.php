<?php

namespace App\EasyAdmin\Field;

use A2lix\TranslationFormBundle\Form\Type\TranslationsType;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\FieldTrait;
use Symfony\Contracts\Translation\TranslatableInterface;

final class TranslationField implements FieldInterface
{
    use FieldTrait;

    public static function new(string $propertyName, TranslatableInterface|string|bool|null $label = null): self
    {
        return (new self())
            ->setProperty($propertyName)
            ->setLabel($label)
            ->setFormType(TranslationsType::class)
            ->addFormTheme('@A2lixTranslationForm/bootstrap_5_layout.html.twig')
            ->setFormTypeOptions([
                'by_reference' => false,
                'default_locale' => 'en',
                'enabled_locales' => ['en', 'de', 'nl', 'fr', 'it', 'es', 'pl'],
                'required_locales' => ['en'],
            ]);
    }
}

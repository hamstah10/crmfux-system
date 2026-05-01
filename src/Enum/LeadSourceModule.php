<?php

namespace App\Enum;

enum LeadSourceModule: string
{
    case Chiptuning               = 'chiptuning';
    case FahrzeugdatenApi         = 'fahrzeugdaten_api';
    case WebsiteWidget            = 'website_widget';
    case Rechnungen               = 'rechnungen';
    case ProdukteUndDienstleistungen = 'produkte_dienstleistungen';
    case Kommunikation            = 'kommunikation';
    case Zahlungen                = 'zahlungen';
    case Analytics                = 'analytics';
    case FileUpload               = 'file_upload';
    case Pricing                  = 'pricing';
    case DemoGeneral              = 'demo_general';
    case HeroCta                  = 'hero_cta';
    case CtaBanner                = 'cta_banner';
    case Unknown                  = 'unknown';

    public function label(): string
    {
        return match($this) {
            self::Chiptuning               => 'Chiptuning-Konfigurator',
            self::FahrzeugdatenApi         => 'Fahrzeugdaten-API',
            self::WebsiteWidget            => 'Website-Widget',
            self::Rechnungen               => 'Rechnungen',
            self::ProdukteUndDienstleistungen => 'Produkte & Dienstleistungen',
            self::Kommunikation            => 'Kommunikation',
            self::Zahlungen                => 'Zahlungen',
            self::Analytics                => 'Analytics',
            self::FileUpload               => 'File-Upload',
            self::Pricing                  => 'Pricing',
            self::DemoGeneral              => 'Demo-Anfrage',
            self::HeroCta                  => 'Hero CTA',
            self::CtaBanner                => 'CTA Banner',
            self::Unknown                  => 'Unbekannt',
        };
    }

    public static function fromStringOrUnknown(string $value): self
    {
        return self::tryFrom($value) ?? self::Unknown;
    }
}

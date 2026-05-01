<?php

namespace App\Service\CRM;

use App\Enum\LeadSourceModule;

class LeadPayloadHelper
{
    public function getSummary(?array $payload, ?LeadSourceModule $sourceModule): string
    {
        if (empty($payload) || $sourceModule === null) {
            return '';
        }

        return match($sourceModule) {
            LeadSourceModule::Chiptuning       => $this->chiptuningummary($payload),
            LeadSourceModule::WebsiteWidget    => $this->widgetSummary($payload),
            LeadSourceModule::Rechnungen       => $this->rechnungenSummary($payload),
            LeadSourceModule::Zahlungen        => $this->zahlungenSummary($payload),
            LeadSourceModule::FahrzeugdatenApi => $this->fahrzeugdatenSummary($payload),
            LeadSourceModule::Pricing          => $this->pricingSummary($payload),
            LeadSourceModule::DemoGeneral      => $this->demoSummary($payload),
            default                            => $this->genericSummary($payload),
        };
    }

    public function renderPayloadHtml(?array $payload, ?LeadSourceModule $module): string
    {
        if (empty($payload)) {
            return '<span style="color:#555">—</span>';
        }

        $labels  = $this->getFieldLabels($module);
        $sections = [
            'vehicle' => 'Fahrzeug',
            'fields'  => 'Formularfelder',
            'pricing' => 'Paket / Pricing',
            'meta'    => 'Meta',
            'privacy' => 'Datenschutz',
        ];

        $html = '';

        foreach ($sections as $sectionKey => $sectionTitle) {
            if (empty($payload[$sectionKey]) || !is_array($payload[$sectionKey])) {
                continue;
            }

            $rows = '';
            foreach ($payload[$sectionKey] as $key => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $label        = $labels[$sectionKey][$key] ?? $this->humanizeKey($key);
                $displayValue = is_array($value)
                    ? htmlspecialchars(implode(', ', $value))
                    : htmlspecialchars((string) $value);

                $rows .= sprintf(
                    '<tr>'
                    . '<td style="padding:5px 16px 5px 0;color:#888;white-space:nowrap;font-size:12px;vertical-align:top">%s</td>'
                    . '<td style="padding:5px 0;color:#ddd;font-size:13px">%s</td>'
                    . '</tr>',
                    htmlspecialchars($label),
                    $displayValue
                );
            }

            if ($rows === '') {
                continue;
            }

            $html .= sprintf(
                '<div style="margin-bottom:16px">'
                . '<div style="font-size:10px;color:#555;text-transform:uppercase;letter-spacing:.6px;margin-bottom:6px;font-weight:600">%s</div>'
                . '<table style="border-collapse:collapse;width:100%%">%s</table>'
                . '</div>',
                $sectionTitle,
                $rows
            );
        }

        // Unbekannte Top-Level-Keys (skalare Werte)
        $extra = '';
        foreach ($payload as $key => $value) {
            if (isset($sections[$key])) {
                continue;
            }
            if (is_scalar($value) && $value !== '' && $value !== null) {
                $extra .= sprintf(
                    '<tr>'
                    . '<td style="padding:5px 16px 5px 0;color:#888;white-space:nowrap;font-size:12px">%s</td>'
                    . '<td style="padding:5px 0;color:#ddd;font-size:13px">%s</td>'
                    . '</tr>',
                    htmlspecialchars($this->humanizeKey($key)),
                    htmlspecialchars((string) $value)
                );
            }
        }
        if ($extra !== '') {
            $html .= '<div style="margin-bottom:16px">'
                . '<div style="font-size:10px;color:#555;text-transform:uppercase;letter-spacing:.6px;margin-bottom:6px;font-weight:600">Weitere Felder</div>'
                . '<table style="border-collapse:collapse;width:100%">' . $extra . '</table>'
                . '</div>';
        }

        return $html ?: '<span style="color:#555">—</span>';
    }

    public function getReadableGroups(?array $payload): array
    {
        if (empty($payload)) {
            return [];
        }

        $groups = [];

        if (!empty($payload['vehicle'])) {
            $groups['Fahrzeug'] = $this->formatGroup($payload['vehicle']);
        }
        if (!empty($payload['fields'])) {
            $groups['Formularfelder'] = $this->formatGroup($payload['fields']);
        }
        if (!empty($payload['pricing'])) {
            $groups['Pricing'] = $this->formatGroup($payload['pricing']);
        }
        if (!empty($payload['privacy'])) {
            $groups['Datenschutz'] = $this->formatGroup($payload['privacy']);
        }
        if (!empty($payload['meta'])) {
            $groups['Meta'] = $this->formatGroup($payload['meta']);
        }

        return $groups;
    }

    // ── Field-Label-Maps ───────────────────────────────────────────────────────

    private function getFieldLabels(?LeadSourceModule $module): array
    {
        $base = [
            'vehicle' => [
                'brand'      => 'Marke',
                'model'      => 'Modell',
                'motor'      => 'Motor',
                'engineCode' => 'Motorcode',
                'year'       => 'Baujahr',
                'fuelType'   => 'Kraftstoff',
                'stage'      => 'Stage',
                'stockHp'    => 'Serienleistung (PS)',
                'stockNm'    => 'Seriendrehmoment (Nm)',
                'tunedHp'    => 'Tuning-Leistung (PS)',
                'tunedNm'    => 'Tuning-Drehmoment (Nm)',
            ],
            'fields' => [
                'message'       => 'Nachricht',
                'additionalInfo'=> 'Weitere Infos',
            ],
            'pricing' => [
                'selectedPackage' => 'Gewähltes Paket',
                'billingCycle'    => 'Abrechnungszyklus',
            ],
            'meta' => [
                'source'    => 'Quelle',
                'page'      => 'Seite',
                'referrer'  => 'Referrer',
            ],
            'privacy' => [
                'accepted'  => 'Akzeptiert',
                'acceptedAt'=> 'Zeitpunkt',
            ],
        ];

        $moduleFields = match ($module) {
            LeadSourceModule::Chiptuning => [
                'fields' => [
                    'message'        => 'Nachricht',
                    'additionalInfo' => 'Weitere Infos',
                    'preferredDate'  => 'Wunschtermin',
                ],
            ],
            LeadSourceModule::WebsiteWidget => [
                'fields' => [
                    'platform'        => 'Website-Plattform',
                    'mainGoal'        => 'Hauptziel',
                    'brandColor'      => 'Markenfarbe',
                    'currentWidget'   => 'Aktuelles Widget',
                    'monthlyVisitors' => 'Besucher/Monat',
                    'message'         => 'Nachricht',
                ],
            ],
            LeadSourceModule::Rechnungen => [
                'fields' => [
                    'aktuellesTool'       => 'Aktuelles Tool',
                    'rechnungenProMonat'  => 'Rechnungen/Monat',
                    'lexofficeAnbinden'   => 'Lexoffice anbinden',
                    'message'             => 'Nachricht',
                ],
            ],
            LeadSourceModule::Zahlungen => [
                'fields' => [
                    'wunschZahlungsanbieter'       => 'Zahlungsanbieter',
                    'standardAnzahlungProzent'     => 'Anzahlung (%)',
                    'durchschnittlicherAuftragswert' => 'Ø Auftragswert (€)',
                    'message'                      => 'Nachricht',
                ],
            ],
            LeadSourceModule::FahrzeugdatenApi => [
                'fields' => [
                    'marke'           => 'Marke',
                    'modellMotor'     => 'Modell / Motor',
                    'wunschStage'     => 'Gewünschte Stage',
                    'anfragenProMonat'=> 'Anfragen/Monat',
                    'message'         => 'Nachricht',
                ],
            ],
            LeadSourceModule::Kommunikation => [
                'fields' => [
                    'aktuellesTool'   => 'Aktuelles Tool',
                    'newsletterTool'  => 'Newsletter-Tool',
                    'automationBedarf'=> 'Automation-Bedarf',
                    'message'         => 'Nachricht',
                ],
            ],
            LeadSourceModule::ProdukteUndDienstleistungen => [
                'fields' => [
                    'anzahlProdukte'   => 'Anzahl Produkte',
                    'aktuellesTool'    => 'Aktuelles Tool',
                    'kategorien'       => 'Kategorien',
                    'message'          => 'Nachricht',
                ],
            ],
            LeadSourceModule::Analytics => [
                'fields' => [
                    'aktuellesTool'   => 'Aktuelles Tool',
                    'wichtigeKPIs'    => 'Wichtige KPIs',
                    'reportingBedarf' => 'Reporting-Bedarf',
                    'message'         => 'Nachricht',
                ],
            ],
            LeadSourceModule::FileUpload => [
                'fields' => [
                    'useCases'   => 'Use Cases',
                    'dateitypen' => 'Dateitypen',
                    'message'    => 'Nachricht',
                ],
            ],
            default => [
                'fields' => [
                    'message'    => 'Nachricht',
                    'company'    => 'Firma',
                    'interest'   => 'Interesse',
                    'additionalInfo' => 'Weitere Infos',
                ],
            ],
        };

        return array_replace_recursive($base, $moduleFields);
    }

    private function humanizeKey(string $key): string
    {
        $words = preg_replace('/([A-Z])/', ' $1', $key) ?? $key;
        $words = str_replace('_', ' ', $words);
        return ucfirst(trim($words));
    }

    // ── Summary helpers ────────────────────────────────────────────────────────

    private function chiptuningummary(array $payload): string
    {
        $v = $payload['vehicle'] ?? [];
        if (empty($v)) {
            return 'Chiptuning-Anfrage';
        }

        $brand = $v['brand'] ?? '';
        $model = $v['model'] ?? '';
        $stage = $v['stage'] ?? '';
        $stock = isset($v['stockHp']) ? "{$v['stockHp']} PS / {$v['stockNm']} Nm" : '';
        $tuned = isset($v['tunedHp']) ? "{$v['tunedHp']} PS / {$v['tunedNm']} Nm" : '';

        $parts  = array_filter([$brand, $model, $stage]);
        $result = implode(' ', $parts);
        if ($stock && $tuned) {
            $result .= " – $stock → $tuned";
        }

        return $result ?: 'Chiptuning-Anfrage';
    }

    private function chiptuningsummary(array $payload): string
    {
        return $this->chiptuningummary($payload);
    }

    private function widgetSummary(array $payload): string
    {
        $f     = $payload['fields'] ?? [];
        $parts = array_filter([
            !empty($f['platform'])  ? $f['platform'] . ' Website' : null,
            !empty($f['mainGoal'])  ? 'Ziel: ' . $f['mainGoal']   : null,
            !empty($f['brandColor'])? 'Farbe ' . $f['brandColor']  : null,
        ]);

        return implode(', ', $parts) ?: 'Website-Widget Anfrage';
    }

    private function rechnungenSummary(array $payload): string
    {
        $f     = $payload['fields'] ?? [];
        $parts = array_filter([
            !empty($f['aktuellesTool'])      ? 'Tool: ' . $f['aktuellesTool']                : null,
            !empty($f['rechnungenProMonat']) ? $f['rechnungenProMonat'] . ' Rechnungen/Monat': null,
            !empty($f['lexofficeAnbinden'])  ? 'Lexoffice: ' . $f['lexofficeAnbinden']       : null,
        ]);

        return implode(', ', $parts) ?: 'Rechnungen-Anfrage';
    }

    private function zahlungenSummary(array $payload): string
    {
        $f     = $payload['fields'] ?? [];
        $parts = array_filter([
            !empty($f['wunschZahlungsanbieter'])         ? $f['wunschZahlungsanbieter']                         : null,
            !empty($f['standardAnzahlungProzent'])       ? $f['standardAnzahlungProzent'] . '% Anzahlung'       : null,
            !empty($f['durchschnittlicherAuftragswert']) ? 'Ø Auftrag ' . $f['durchschnittlicherAuftragswert'] . ' €' : null,
        ]);

        return implode(', ', $parts) ?: 'Zahlungen-Anfrage';
    }

    private function fahrzeugdatenSummary(array $payload): string
    {
        $f     = $payload['fields'] ?? [];
        $parts = array_filter([
            !empty($f['marke'])            ? $f['marke']                                : null,
            !empty($f['modellMotor'])      ? $f['modellMotor']                          : null,
            !empty($f['wunschStage'])      ? $f['wunschStage']                          : null,
            !empty($f['anfragenProMonat']) ? $f['anfragenProMonat'] . ' Anfragen/Monat' : null,
        ]);

        return implode(', ', $parts) ?: 'Fahrzeugdaten-API Anfrage';
    }

    private function pricingSummary(array $payload): string
    {
        $p = $payload['pricing'] ?? [];
        if (!empty($p['selectedPackage'])) {
            return 'Paket: ' . $p['selectedPackage'];
        }

        return 'Pricing-Anfrage';
    }

    private function demoSummary(array $payload): string
    {
        $f = $payload['fields'] ?? [];
        if (!empty($f['message'])) {
            return mb_strimwidth($f['message'], 0, 100, '…');
        }

        return 'Demo-Anfrage';
    }

    private function genericSummary(array $payload): string
    {
        $f = $payload['fields'] ?? [];
        if (!empty($f)) {
            $first = array_slice($f, 0, 3, true);
            return implode(', ', array_filter(array_values($first)));
        }

        return '';
    }

    private function formatGroup(array $group): array
    {
        $result = [];
        foreach ($group as $key => $value) {
            if (is_scalar($value) && $value !== '' && $value !== null) {
                $result[$key] = (string) $value;
            }
        }

        return $result;
    }
}

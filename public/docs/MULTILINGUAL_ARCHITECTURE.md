# Mehrsprachigkeit / Internationalisierung (i18n) — Architekturvorgabe

**Stand:** 2026-05-01  
**Status:** Verbindliche Spezifikation für MVP + Erweiterung

## Ziel
Mehrsprachigkeit wird als **System-Feature** umgesetzt (nicht als nachträgliche Übersetzungsschicht), tenant-fähig und modulübergreifend für:
- Superadmin
- Tenant-Admin Dashboard
- Website-Konfigurator / Widget
- Angebote
- Rechnungen
- E-Mails
- PDFs

## 1) Sprachmodell (Trennung der Ebenen)
- `systemLocale`: Sprache der Plattform/Systemtexte
- `tenant.defaultLocale`: Standardsprache je Händler
- `tenant.enabledLocales[]`: aktivierte Sprachen je Händler
- `tenant.fallbackLocale`: Fallback je Händler
- `user.locale`: UI-Sprache je Mitarbeiter
- `customer.preferredLocale`: Kundensprache
- `quote.quoteLocale`: Sprache des Angebotsdokuments
- `invoice.invoiceLocale`: Sprache des Rechnungsdokuments
- `emailTemplate.locale`: Sprache der Vorlage

Wichtig: Sprache ist getrennt von Land/Währung/Steuer:
- `locale` (z. B. `de`, `en`)
- `country` (z. B. `DE`, `NL`)
- `currency` (z. B. `EUR`, `CHF`)
- `taxProfile` (z. B. `DE_STANDARD`)
- `timezone` (z. B. `Europe/Berlin`)

## 2) MVP-Sprachen
- Deutsch (`de`)
- Englisch (`en`)

Erweiterung vorbereitet auf:
- Niederländisch (`nl`)
- Französisch (`fr`)
- Italienisch (`it`)
- Spanisch (`es`)
- Polnisch (`pl`)

## 3) Fallback-Logik (verbindlich)
Bei fehlender Übersetzung:
1. Kundensprache (`customer.preferredLocale`)
2. Tenant-Fallback (`tenant.fallbackLocale`)
3. System-Fallback (`de`)

## 4) Übersetzungsquellen
### A) Systemtexte (Datei-basiert)
- Symfony Translation Files:
  - `translations/messages.de.yaml`, `translations/messages.en.yaml`
  - `translations/crm.de.yaml`, `translations/crm.en.yaml`
  - `translations/invoices.de.yaml`, `translations/invoices.en.yaml`
  - optional `translations/admin.*.yaml`

### B) Händlertexte (DB-basiert)
Tenant-spezifische Inhalte pro Sprache in DB:
- Angebots-Einleitung/Fußtext
- Rechnungstexte
- E-Mail-Vorlagen
- Widget-CTA / Danke-Text
- AGB-/Datenschutzhinweise

## 5) Datenmodell (MVP)
### Tenant (Erweiterung)
- `defaultLocale: string`
- `enabledLocales: json`
- `fallbackLocale: string`
- bestehend weiter nutzen: `country`, `currency`, `timezone`
- optional: `taxProfile: string`

### User (bestehend/festziehen)
- `locale: string` (bereits vorhanden, als UI-Locale verwenden)

### Customer (Erweiterung)
- `preferredLocale: string|null`

### Quote (Erweiterung)
- `quoteLocale: string`

### Invoice (Erweiterung)
- `invoiceLocale: string`

### TenantTextTemplate (neu)
- `tenant`
- `type` (z. B. `quote_intro`, `invoice_footer`, `appointment_confirmation`)
- `key`
- `locale`
- `subject` (für Mail)
- `content`
- `isDefault`

## 6) Modul-spezifische Anforderungen
### Rechnungsmodul
- `invoiceLocale` wird pro Rechnung gespeichert.
- Texte/Positionsbeschreibungen werden im CRM in `invoiceLocale` erzeugt.
- Bei Lexoffice-Integration werden fertige Texte übertragen (keine Übersetzung in Lexoffice erwarten).

### Angebotsmodul
- `quoteLocale` pro Angebot speichern.
- PDF/Versandtext aus kundenspezifischer Sprache rendern.

### Kommunikation
- E-Mail-Templates sprachabhängig.
- Fallback-Kette gemäß Abschnitt 3.

### Website-Widget / Konfigurator
- Locale per Query oder Embed:
  - `?locale=de`
  - `data-locale="en"`
- API akzeptiert `Accept-Language` und `?locale=...`.

## 7) UI / API Technik
### Symfony Backend
- Translation Component für Systemtexte.
- Locale-Resolver/Listener:
  - Backoffice: `user.locale` -> fallback `tenant.defaultLocale`
  - Public/API: Request-Locale -> fallback tenant/system
- DB-Templates für tenant-spezifische Inhalte.

### React (Dashboard/Widget)
- `i18next` als Standard.
- Namespaces analog Backend-Domänen (crm, invoices, widget, common).

## 8) Superadmin-Funktionen
- Systemsprachen verwalten
- Default-/Fallback-Sprache definieren
- Tenant-Sprachen aktivieren/deaktivieren
- Fehlende Übersetzungen monitoren
- Standardvorlagen pro Sprache pflegen

## 9) Tenant-Funktionen
Bereich „Sprache & Region“:
- Standardsprache
- aktive Kundensprachen
- Fallback-Sprache
- Datums-/Zahlenformat
- Währung, Land, Zeitzone, Steuerprofil

Bereich „Vorlagen je Sprache“:
- Angebot
- Rechnung
- E-Mail-Typen
- Widget-Texte

## 10) Umsetzungsplan (empfohlen)
1. Datenmodell-Migrationen (Tenant, Customer, Quote, Invoice, Template-Entity)
2. Locale-Resolver + Fallback-Service
3. Translation-Dateien `de/en` für Kernmodule
4. Template-Engine für tenant-spezifische Texte
5. Rechnungs-/Angebotsrendering auf `invoiceLocale`/`quoteLocale`
6. Widget/API Locale-Parameter + Header-Support
7. Superadmin + Tenant UI für Sprachverwaltung
8. Smoke-Tests für Fallback und Dokumentensprache

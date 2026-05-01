# TuningFlow CRM – Feature- und Modulübersicht

## 1. Produkt in einem Satz
TuningFlow ist ein **Multi-Tenant CRM für Chiptuning-Betriebe**, das Lead-Erfassung (Website + Widget), Fahrzeugdaten, Angebot/Rechnung, Zahlungen, Kommunikation, Katalog und Analytics in einer Plattform verbindet.

## 2. Zielgruppe und Nutzen
- Chiptuning-Werkstätten und Händler mit mehreren Leads/Fahrzeugen pro Woche
- Teams, die aus Web-Anfragen schnell in Angebote und Aufträge überführen wollen
- Betriebe, die standardisierte Produkte/Services (z. B. Stage 1, DSG, Dyno) sauber verkaufen und auswerten wollen

Business-Nutzen:
- Schnellere Bearbeitung vom Lead bis Zahlung
- Weniger manuelle Erfassung (Vorlagen, Katalog, Fahrzeug-Referenzen)
- Bessere Steuerung durch KPI/Analytics
- SaaS-fähig durch Tenant-Isolation, Modulfreischaltung und Abo-Modelle

## 3. Mandantenfähigkeit (Multi-Tenant)
- Jeder Händler ist ein eigener **Tenant**
- Daten sind tenant-isoliert (Kunden, Fahrzeuge, Angebote, Rechnungen, Zahlungen, Katalog, Kommunikation)
- Module werden pro Tenant über `tenant_modules` aktiviert/deaktiviert
- Superadmin verwaltet Plattform, Pläne, Abos und globale Übersicht

## 4. Rollenmodell
- `ROLE_SUPER_ADMIN`: Plattformverwaltung, Pläne, Module, tenantübergreifende Steuerung
- `ROLE_TENANT_ADMIN`: Vollzugriff innerhalb eines Tenants (CRM, Einstellungen, Module)
- `ROLE_TENANT_USER`: Operative Arbeit (Leads, Fahrzeuge, Angebote, Aufträge etc.)

## 5. Kernmodule (funktional + technisch)

### 5.1 `crm_core` (Core)
Funktion:
- Leads, Kunden, Fahrzeuge, Termine, Notizen, Follow-ups
- Basisprozess vom Erstkontakt bis Abschluss

Technisch:
- Hauptentitäten: `Lead`, `Customer`, `Vehicle`, `Appointment`, `FollowUp`, `Note`
- Dashboard-KPIs und operative Listen/CRUD

### 5.2 `billing` (Rechnungen)
Funktion:
- Erstellung und Verwaltung von Rechnungen inkl. Positionen und Status
- Snapshot von Kunden-/Fahrzeug-/Firmendaten auf Rechnungsebene

Technisch:
- Entitäten: `Invoice`, `InvoiceItem`, `InvoiceNumberRange`, `InvoiceSyncLog`
- Status- und Payment-Status-Führung

### 5.3 `payments` (Zahlungen)
Funktion:
- Zahlungslinks zu Auftrag/Angebot/Rechnung
- Zahlungsstatus, Methoden, Transaktionen, öffentliches Zahlungsformular

Technisch:
- Entitäten: `Payment`, `PaymentProviderConnection`, `PaymentTransaction`
- `PaymentService` für Erzeugung, Statuswechsel (`pending`, `paid`, etc.)
- Methoden u. a.: `manual`, `bank_transfer`, `stripe`, `paypal`

### 5.4 `vehicle_api` (Fahrzeugdaten)
Funktion:
- Fahrzeug-/Motor-Referenzen aus externer API
- Stage-Auswahl und Service-Typen für Automotive-Prozesse

Technisch:
- Entitäten: `VehicleApiConnection`, `ApiVehicleReference`, `StageSelection`, `ServiceType`, `VehicleApiCache`
- API-Suche + Mapping in Leads/Fahrzeuge/Angebote

### 5.5 `website_widget` (Website Widget)
Funktion:
- Einbettbares Widget für Lead-Erfassung auf Händler-Websites
- Übergabe in CRM inkl. Fahrzeug-/Stage-Selektion

Technisch:
- Entitäten: `WidgetConfig`, `WidgetSubmission`
- API/Frontend-Endpunkte für Embed, Config, Lead-Erstellung
- Tracking und Conversion-Auswertung über Submissions

### 5.6 `communication` (Kommunikation)
Funktion:
- Vorlagenbasierte E-Mails
- Automationsregeln (Trigger + Delay + Bedingungen)
- Kommunikationshistorie

Technisch:
- Entitäten: `EmailTemplate`, `AutomationRule`, `AutomationJob`, `CommunicationLog`
- Services: Template Rendering, Scheduler, Executor, Mail-Versand

### 5.7 `catalog` (Produkte & Dienstleistungen)
Funktion:
- Verwaltung verkaufbarer Positionen: Produkte, Services, Pakete, Add-ons, Gebühren, Gutscheine
- Kategorien, Tags, Medien, Preislogik, Margen
- Nutzung in Angeboten/Rechnungen/Widget

Technisch:
- Entitäten: `CatalogItem`, `CatalogCategory`, `CatalogTag`, `CatalogMedia`, `CatalogPriceHistory`, `CatalogBundleItem`, optional `CatalogRelation`, `CatalogVehicleRule`
- Services: Preis-/Marge (`CatalogService`), Mapping in Quote/Invoice (`CatalogItemMapperService`), Media-Storage

### 5.8 `analytics` (Auswertungen)
Funktion:
- KPI-Dashboard, Funnel, Zeitreihen, Quellen, Statusverteilung
- Exporte (CSV) für Leads, Aufträge, Umsatz, Fahrzeuge

Technisch:
- `TenantAnalyticsService` + Query-Layer (`LeadAnalyticsQuery`, `QuoteAnalyticsQuery`, `OrderAnalyticsQuery`, `InvoiceAnalyticsQuery`, `PaymentAnalyticsQuery`, `VehicleAnalyticsQuery`, `WidgetAnalyticsQuery`, `CommunicationAnalyticsQuery`)
- Chart-Builder für visuelle Auswertung
- Zeitraumbasierte Filter inkl. Presets

### 5.9 `partner_portal` (Platzhalter/Erweiterung)
Funktion:
- Für externe Partnerzugänge vorgesehen
- In Plänen/Modulen bereits berücksichtigt

### 5.10 `file_upload` (Basis)
Funktion:
- Fundament für Upload-Use-Cases
- Relevanz insbesondere für Katalog-Medien/Dokumente

## 6. End-to-End Geschäftsprozesse

### Lead-to-Cash
1. Lead kommt über **TuningFlow-Website**, Widget, API oder manuell
2. Fahrzeugdaten und Stage werden ergänzt
3. Angebot wird erstellt (optional aus Katalog)
4. Auftrag entsteht aus akzeptiertem Angebot
5. Rechnung wird erstellt
6. Zahlung wird über Zahlungslink oder manuell verbucht
7. KPI/Analytics zeigen Conversion, Umsatz, offene Beträge

### Kataloggestützter Verkauf
1. Tenant pflegt `CatalogItem` + Preise + Medien
2. Position wird per Klick in Angebot/Rechnung übernommen
3. Preis/Marge bleiben nachvollziehbar
4. Widget kann freigegebene Add-ons öffentlich anbieten

## 7. Abos, Pläne und Plattform-Abrechnung

### Planmodell
- Entität: `SubscriptionPlan`
- Typische Felder:
  - `monthlyPriceNet`, `yearlyPriceNet`, `taxRate`, `currency`
  - Limits (`userLimit`, `apiRequestLimit`, optional weitere)
  - `includesJson.modules` (Modulumfang pro Plan)

### Tenant-Abo
- Entität: `TenantSubscription`
- Felder:
  - `status` (z. B. trial, active, past_due)
  - `billingInterval` (monthly/yearly)
  - `currentPeriodStart/End`, `nextBillingAt`
  - `priceNet`, `priceGross`, `paymentStatus`

### Plattform-Billing (SaaS)
- Entitäten: `PlatformInvoice`, `PlatformInvoiceItem`, `PlatformPayment`, `PlatformBillingSettings`
- Zweck: Plattformseitige Abrechnung zwischen TuningFlow und Tenant

## 8. Wichtige Integrationen
- Fahrzeugdatenanbieter (API-basiert)
- Zahlungsanbieter (manual/stripe/paypal vorbereitet)
- Website-Widget (Embed + API)
- Kommunikationskanäle (E-Mail-Automation)
- **TuningFlow-Website** (`crmfux.intelligent-automotive.de`) über `POST /api/leads/submit` (siehe Abschnitt 12)

## 9. Sicherheit und Compliance (Kurzüberblick)

- Tenant-Isolation auf Daten- und Zugriffsebene
- Modulprüfung vor Funktionszugriff
- Rollen-/Rechtekonzept
- Öffentliche Endpunkte nur für definierte Use-Cases (Widget/Payment)
- Upload-/Medienpfade getrennt (öffentlich vs. intern) je nach Typ

## 10. Demo-/Fixture-Umfang (aktueller Stand)
- Vollständige Demo-Daten inkl.:
  - CRM-Kernobjekte (Leads, Kunden, Fahrzeuge, Termine, Follow-ups)
  - Angebote, Aufträge, Rechnungen
  - Zahlungen + Transaktionen + Provider-Verbindungen
  - Widget-Konfiguration + Submissions
  - Katalog + Medien + Preisdaten
  - E-Mail-Vorlagen + Automationsregeln + Jobs
  - Fahrzeugdaten (Service-Typen, Stage-Auswahl, API-Referenzen)
  - Zeitverteilte Datenhistorie für realistische Analytics-Charts

## 11. Produktpositionierung
TuningFlow verbindet **CRM + Automotive-Daten + Commerce + Automation + Reporting** in einem modularen SaaS-System.  
Das Ergebnis ist ein durchgängiger operativer Standard für Chiptuning-Betriebe, von der Anfrage bis zur bezahlten Rechnung.

---

## 12. Website-Lead-Intake

### Übersicht
Die TuningFlow-Website (`crmfux.intelligent-automotive.de`) sendet Anfragen aus verschiedenen Formularen direkt in die zentrale Lead-Datenbank des CRM. Website-Leads sind **tenant-unabhängig** (`tenant = null`) und landen im **SuperAdmin-Bereich**.

### Architektur

```
crmfux.intelligent-automotive.de
  └── Formular (Chiptuning / Modul / Pricing / Demo / CTA)
        └── POST /api/leads/submit
              └── WebsiteLeadService
                    └── leads (tenant = null)
                          └── SuperAdmin /superadmin/website-lead
```

### Lead-Datenmodell (Erweiterungen gegenüber CRM-Lead)

| Feld | Beschreibung |
|---|---|
| `source_module` | Enum — welches Modul/Formular die Anfrage ausgelöst hat |
| `source_component` | Name der React-Komponente |
| `payload` | JSON — modul-spezifische Formularfelder |
| `utm_source/medium/campaign/term/content` | UTM-Tracking aus URL-Parametern |
| `ip_address` | IP des Absenders |
| `privacy_accepted` / `privacy_accepted_at` | DSGVO-Nachweis |
| `internal_notes` | Interne Notizen des SuperAdmin-Teams |

### `source_module` Enum

| Wert | Quelle |
|---|---|
| `chiptuning` | Startseite Konfigurator |
| `fahrzeugdaten_api` | `/module/fahrzeugdaten-api` |
| `website_widget` | `/module/website-widget` |
| `rechnungen` | `/module/rechnungen` |
| `produkte_dienstleistungen` | `/module/produkte-dienstleistungen` |
| `kommunikation` | `/module/kommunikation` |
| `zahlungen` | `/module/zahlungen` |
| `analytics` | `/module/analytics` |
| `file_upload` | `/module/file-upload` |
| `pricing` | Pricing-Buttons |
| `demo_general` | Demo-Sektion |
| `hero_cta` | Hero CTA |
| `cta_banner` | CTA Banner |

### Spam-Schutz (3 Ebenen)
1. **Honeypot** — Feld `website` muss leer bleiben
2. **Mindest-Absendezeit** — 3 Sekunden zwischen Form-Load und Submit (`_formTime`)
3. **Rate Limit** — max. 10 Submissions pro IP pro Stunde

### Payload-Zusammenfassung (automatisch)
`LeadPayloadHelper::getSummary()` generiert aus dem JSON-Payload eine lesbare Zeile je Modultyp:

| Modul | Beispiel |
|---|---|
| `chiptuning` | `Audi A6 3.0 TDI – Stage 1 – 286 PS / 620 Nm → 340 PS / 720 Nm` |
| `website_widget` | `WordPress Website, Ziel: mehr Anfragen, Farbe #b4e600` |
| `rechnungen` | `Tool: Lexoffice, 50 Rechnungen/Monat, Lexoffice: sofort` |
| `zahlungen` | `Stripe + PayPal, 30% Anzahlung, Ø Auftrag 699 €` |
| `pricing` | `Paket: Business` |

### API-Endpunkt
```
POST https://tuningflow.intelligent-automotive.de/api/leads/submit
Content-Type: application/json
```
Vollständige Dokumentation → `API_LEADS.md`

### Neue Dateien
| Datei | Zweck |
|---|---|
| `src/Enum/LeadSourceModule.php` | 14-Werte-Enum mit Label-Mapping |
| `src/Service/CRM/WebsiteLeadService.php` | Validierung, Mapping, Rate-Limit, DB-Persist |
| `src/Service/CRM/LeadPayloadHelper.php` | Payload → lesbare Zusammenfassung |
| `src/Controller/Api/WebsiteLeadController.php` | Public API-Endpoint mit CORS |
| `src/Controller/Admin/SuperAdmin/WebsiteLeadCrudController.php` | EasyAdmin-Ansicht (SuperAdmin) |
| `API_LEADS.md` | Technische Anbindungsdokumentation |


---

## 13. Integrationsbetrieb (Update 2026-05-01)

Lexoffice ist als erster externer Rechnungsprovider operativ vorbereitet:
- Tenant-Settings UI: `/app/settings/lexoffice`
- Manueller Rechnungssync aus dem Rechnungs-Detail
- Polling-Rücksync für Statusübernahme
- Health-Command für letzte Fehlersyncs
- Sync-Log-Übersicht im TenantAdmin

# TuningFlow CRM — Aufgabenliste

**Stack:** Symfony 8.0 / PHP 8.4 / EasyAdmin 5 / MySQL  
**Zuletzt aktualisiert:** 2026-05-01 (Lexoffice Phase-5-Teil umgesetzt)

---

## Phase 1 — Fundament ✅

- [x] Symfony 8.0 Projektstruktur
- [x] Multi-Tenancy-Konzept (Tenant-Entity, TenantContext-Service)
- [x] Core-Entities: `Tenant`, `User`, `Module`, `TenantModule`, `SubscriptionPlan`, `TenantSubscription`, `ActivityLog`
- [x] SuperAdmin-Dashboard (EasyAdmin 5): Mandanten, Nutzer, Module, Pakete, Log
- [x] TenantAdmin-Dashboard (EasyAdmin 5): eigene Route `/app`
- [x] `AbstractTenantCrudController` mit UUID-sicherem QueryBuilder-Filter und Tenant-Ownership-Check
- [x] Rollen: `ROLE_SUPER_ADMIN`, `ROLE_TENANT_ADMIN`, `ROLE_TENANT_USER`
- [x] Fixtures: `AppFixtures` (Superadmin, Module, Demo-Tenant-Seed)
- [x] Doctrine Migrations Workflow

---

## Phase 2 — CRM Core ✅

- [x] Entity `Customer` (Kunden)
- [x] Entity `Vehicle` (Fahrzeuge, mit Tuning-Feldern)
- [x] Entity `Lead` (Leads, Status-Enum)
- [x] Entity `Quote` + `QuoteItem` (Angebote mit Positionen)
- [x] Entity `Order` (Aufträge)
- [x] Entity `Appointment` (Termine)
- [x] CRUD-Controller: `CustomerCrudController`, `VehicleCrudController`, `LeadCrudController`, `QuoteCrudController`, `OrderCrudController`, `AppointmentCrudController`
- [x] Service `LeadConversionService` — Lead → Kunde
- [x] Service `OrderCreationService` — Angebot → Auftrag

---

## Phase 3 — CRM Detailausbau ✅

- [x] Entity `Note` (Notizen zu beliebigen Entitäten)
- [x] Entity `FollowUp` (Follow-ups mit Priorität und Fälligkeit)
- [x] Entity `CommunicationLog` (Kommunikationshistorie)
- [x] CRUD-Controller: `NoteCrudController`, `FollowUpCrudController`
- [x] `NoteRepository` — `findForEntity()` nach Tenant + Typ + ID
- [x] `FollowUpRepository` — `countOverdue()`, `countDueToday()`, `findDueToday()`, `findOpenByTenant()`
- [x] Custom Actions mit `#[AdminRoute]` in allen CRUD-Controllern:
  - Lead: `convertToCustomer`, `markAsLost`
  - Quote: `createOrderFromQuote`, `markAsSent`
  - Order: `markInProgress`, `markCompleted`, `markCancelled`, `markPaid`, `createInvoice`
  - Appointment: `confirmAppointment`, `completeAppointment`, `cancelAppointment`
  - Customer: `newAppointmentForCustomer`
  - FollowUp: `markDone`
- [x] Dashboard mit Statistik-Kacheln (Leads, Kunden, Fahrzeuge, Angebote, Aufträge, Termine, Follow-ups)
- [x] Dashboard mit Listen: Nächste Termine, Fällige Follow-ups
- [x] Modul-Verwaltung im SuperAdmin: Mehrfach-Auswahl per Formular (nicht CRUD)

---

## Phase 3.5 — Demo-Fixtures ✅

- [x] `DemoTenantFixtures`: vollständige Demodaten
  - 2 Nutzer (haendler@demo.de / mitarbeiter@demo.de, Passwort: demo1234)
  - 5 Kunden, 6 Fahrzeuge mit Tuning-Specs
  - 6 Leads (alle Status)
  - 4 Angebote mit QuoteItems + `recalculateTotals()`
  - 3 Aufträge (Completed/Paid, InProgress/DepositPaid, Pending/Open)
  - 5 Termine
  - 5 Notizen, 5 Follow-ups, 4 Kommunikationslogs
  - 2 Rechnungen (bezahlt, versendet) mit Items
  - InvoiceNumberRange (RE-2026-xxxx)

---

## Phase 4 — Rechnungsmodul ✅

- [x] `dompdf/dompdf` installiert
- [x] Enums: `InvoiceStatus` (Draft, Created, Sent, Paid, Overdue, Cancelled, Error), `PaymentStatus` (vorhanden), `InvoiceSyncStatus` (NotSynced, Pending, Synced, Failed), `InvoiceProvider` (Internal, Lexoffice, SevDesk, DatevExport)
- [x] Entity `Invoice` (UUID-ID, Snapshots, `recalculateTotals()`)
- [x] Entity `InvoiceItem` (`calculateTotals()`)
- [x] Entity `InvoiceNumberRange` (`formatNumber()` → `RE-2026-0001`)
- [x] Entity `InvoiceIntegration` (Provider-Konfiguration pro Tenant)
- [x] Entity `InvoiceExternalReference` (externe IDs)
- [x] Entity `InvoiceSyncLog` (Sync-Historie)
- [x] Service `InvoiceNumberService` — Nummernkreis automatisch anlegen/inkrementieren
- [x] Service `InvoiceService` — `createFromOrder()`, `createFromQuote()`, `finalise()`, `markSent()`, `markPaid()`, `cancel()`, `logSync()`
- [x] Service `InvoicePdfService` — Twig → dompdf → `Response`
- [x] `InvoiceCrudController` — Actions: Finalisieren, Versendet, Bezahlt, Stornieren, PDF-Download
- [x] `OrderCrudController` — Action "Rechnung erstellen" (bei abgeschlossenen Aufträgen)
- [x] PDF-Template `templates/pdf/invoice.html.twig` (A4, Positionen-Tabelle, Summen, Snapshots)
- [x] Migration ausgeführt (6 neue Tabellen: invoices, invoice_items, invoice_number_ranges, invoice_integrations, invoice_external_references, invoice_sync_logs)
- [x] Dashboard-Menü: Abschnitt "Abrechnung → Rechnungen"

---

## Phase 4.5 — Fahrzeugdaten-API im CRM ✅

- [x] React-Frontend (`fux-kern-verbindung`) auf Symfony-Backend-Proxy umgestellt (kein hardcoded Token mehr)
  - `API_BASE` → `/api/vehicle-data`, `credentials: 'include'`
  - Vite: `base: '/portal/'`, `outDir: '../../../public/portal'`
- [x] `PortalController` — `/portal` + `/portal/{reactPath}` liefert `public/portal/index.html` (ROLE_TENANT_USER)
- [x] `VehicleApiSelectionDto` — Readonly DTO für alle API-Auswahlfelder
- [x] `VehicleDataMapperService` — Zentrale Mapping-Logik:
  - `applyToLead()`, `applyToVehicle()` (4 Modi), `createVehicleFromSelection()`, `createQuoteItemFromSelection()`
  - `createStageSelection()`, `createApiVehicleReference()`, `logActivity()`, `sendTrackingEvent()`
- [x] `QuoteItem.title` Feld ergänzt + Migration ausgeführt
- [x] `VehicleDataSearchController` — CRM-Workflows als Service (kein eigenes Routing):
  - `createLeadForm()` / `createLead()` — Lead aus API-Motorauswahl erstellen
  - `createVehicleForm()` / `createVehicle()` — Fahrzeugakte aus API erstellen
  - `applyToVehicleForm()` / `applyToVehicle()` — API-Daten auf bestehendes Fahrzeug übertragen
  - `addStageToQuoteForm()` / `addStageToQuote()` — Stage als Angebotsposition einfügen
- [x] `DashboardController` — 4 neue `#[AdminRoute]` Methoden für CRM-Workflows
- [x] `ApiVehicleReferenceCrudController` — Read-only-Liste aller API-Referenzen im TenantAdmin
- [x] Twig-Templates: `engine_details`, `create_lead`, `create_vehicle`, `apply_to_vehicle`, `add_stage_to_quote`

---

## Phase 6 — Website Widget / Lead-Konfigurator ✅

- [x] Modul `website_widget` bereits in Fixtures vorhanden
- [x] `WidgetConfig` Entity (`src/Entity/Widget/WidgetConfig.php`) — Branding, Felder, Datenschutz, Domain-Schutz, Tracking
- [x] `WidgetSubmission` Entity (`src/Entity/Widget/WidgetSubmission.php`) — Status, Payload, IP, Datenschutz, Lead-Relation
- [x] `WidgetConfigService` — `getActiveConfigForTenant()`, `getPublicConfig()`, `isDomainAllowed()`, `getOrCreateConfigForTenant()`
- [x] `WidgetLeadService` — `createLeadFromWidgetSubmission()` mit vollständigem Lead-Mapping, ApiVehicleReference, StageSelection, ActivityLog, Tracking
- [x] `WidgetApiController` (`/api/widget/{tenantSlug}/*`) — 8 Routen, keine Auth, Domain-Prüfung, Rate-Limit (5/IP/h), Honeypot, Zeitprüfung
- [x] `WidgetController` (`/widget/{tenantSlug}` + `/widget/{tenantSlug}/embed.js`) — iFrame-Seite + auto-resize JS
- [x] Widget-Template `templates/frontend/widget_embed.html.twig` — 2-Schritt-Formular (Fahrzeugauswahl + Kontakt), Performance-Card, Stage-Karten, Datenschutz-Checkbox, responsive, CSS Custom Properties
- [x] `WidgetSettingsController` + `templates/admin/tenant/settings/widget.html.twig` — Einbettcode, Farben, Domain-Schutz, Felder konfigurieren, Custom CSS
- [x] `WidgetSubmissionCrudController` (TenantAdmin, read-only)
- [x] `WidgetConfigCrudController` (SuperAdmin, read-only Übersicht)
- [x] TenantAdmin Dashboard: Widget-Leads heute/diese Woche, letzte Anfragen
- [x] Navigation: "Website Widget" Sektion in TenantAdmin-Menü, SuperAdmin-Menü
- [x] Migration ausgeführt (2 neue Tabellen: widget_configs, widget_submissions)

---

## Phase 7 — Kommunikation & Follow-up Automationen ✅

- [x] Entity `EmailTemplate` (`src/Entity/Communication/EmailTemplate.php`) — 10 System-Template-Keys, Tenant nullable (null = global), subject + body
- [x] Entity `MessageTemplate` (`src/Entity/Communication/MessageTemplate.php`) — WhatsApp/SMS/Internal Kanal-Konstanten
- [x] Entity `CommunicationLog` erweitert — Invoice/Appointment-Relationen, provider, providerMessageId, failedAt, failureReason
- [x] Entity `AutomationRule` (`src/Entity/Communication/AutomationRule.php`) — 9 Trigger-Konstanten, delayMinutes, channel, template
- [x] Entity `AutomationJob` (`src/Entity/Communication/AutomationJob.php`) — pending/processing/done/failed/cancelled Status
- [x] Repository `EmailTemplateRepository` — `findAllForTenant()` (tenant-spezifisch + globale System-Templates)
- [x] Repository `AutomationRuleRepository` — `findActiveTriggerRules()`, `findByTenant()`
- [x] Repository `AutomationJobRepository` — `findDueJobs()`, `findPendingForRuleAndEntity()`, `findPendingForEntity()`
- [x] Service `TemplateRendererService` — `{{ variable }}` Syntax, Kontext-Builder für Customer/Lead/Quote/Order/Invoice/Appointment/Tenant
- [x] Service `MailService` — `sendTemplateEmail()`, `sendRawEmail()`, `resolveTemplate()` (Tenant-Override → Global-Fallback), CommunicationLog-Eintrag
- [x] Service `AutomationExecutorService` — Entity-Kontext aufbauen, Empfänger auflösen, E-Mail via MailService senden
- [x] Service `AutomationSchedulerService` — `scheduleForTrigger()`, `cancelJobsForEntity()`, `runDueJobs()`
- [x] Service `FollowUpAutomationService` — `sendDueTodayReminders()` für alle Mandanten
- [x] Console Command `tuningflow:automation:run` — fällige Jobs ausführen
- [x] Console Command `tuningflow:followups:check` — Follow-up-Erinnerungen versenden
- [x] `EmailTemplateCrudController` (TenantAdmin) — eigene Templates + globale System-Templates anzeigen
- [x] `AutomationRuleCrudController` (TenantAdmin) — Trigger/Kanal/Vorlage/Verzögerung konfigurieren
- [x] `CommunicationLogCrudController` (TenantAdmin) — read-only, Badges für Kanal/Status
- [x] `CommunicationSettingsController` (TenantAdmin) — Übersichtsseite mit Verlinkungen + Template-Variablen-Referenz
- [x] TenantAdmin Dashboard: Kommunikations-Sektion mit 4 Menüpunkten (modul-gesichert)
- [x] AdminRoute `/settings/communication` in DashboardController
- [x] Migration ausgeführt (4 neue Tabellen: email_templates, message_templates, automation_rules, automation_jobs + CommunicationLog-Spalten)

---

## Phase 8 — Zahlungen / Zahlungslinks / Anzahlungen ✅

- [x] Entity `Payment` (`src/Entity/Billing/Payment.php`) — UUID-ID, publicToken (hex64), Status: pending/paid/failed/refunded/cancelled/expired, Method: manual/bank_transfer/cash/stripe/paypal, Relationen: tenant/customer/order/invoice/quote
- [x] Entity `PaymentProviderConnection` (`src/Entity/Billing/PaymentProviderConnection.php`) — UniqueConstraint [tenant_id, provider], bankDetails, credentialsJson, webhookSecret
- [x] Entity `PaymentTransaction` (`src/Entity/Billing/PaymentTransaction.php`) — ManyToOne Payment (CASCADE), provider, externalId, status, amount, rawResponse
- [x] Repository `PaymentRepository` — `findByToken()`, `findByTenant()`, `countPendingByTenant()`
- [x] Service `PaymentService` — `createForInvoice()`, `createForOrder()`, `createForQuote()`, `markPaid()` (synct PaymentStatus auf Invoice/Order), `cancel()`, `getProviderConnection()`, `getOrCreateProviderConnection()`
- [x] Frontend Controller `PaymentController` — `GET /pay/{token}` (public_payment_page), `POST /pay/{token}/confirm` (public_payment_confirm, nur manual)
- [x] Template `templates/frontend/payment.html.twig` — Standalone Bootstrap 5, Status-Badge, Betrag, Bankverbindung, manuelle Bestätigung mit CSRF
- [x] `PaymentCrudController` (TenantAdmin) — read-only (NEW/EDIT/BATCH_DELETE disabled), Actions: markPaid, cancelPayment, copyLink
- [x] `InvoiceCrudController` — `createPaymentLink` Action + AdminRoute `/create-payment-link`
- [x] `OrderCrudController` — `createPaymentLink` Action + AdminRoute `/create-payment-link`, PaymentService injiziert
- [x] `PaymentSettingsController` (TenantAdmin) — POST-Formulare für Manual/Stripe/PayPal Provider-Konfiguration
- [x] Template `templates/admin/tenant/settings/payment.html.twig` — 3 Sektionen (Manuell, Stripe, PayPal) mit Aktivierungs-Checkboxen
- [x] TenantAdmin Dashboard — Menüpunkte `Zahlungen` + `Zahlungseinstellungen` unter Abrechnung, AdminRoute `/settings/payment`
- [x] Migration ausgeführt (3 neue Tabellen: payments, payment_provider_connections, payment_transactions)

---

## Phase 9 — Analytics & Reporting ✅

- [x] `symfony/ux-chartjs` installiert, importmap.php aktualisiert
- [x] DTOs: `DateRangeDto` (Presets + custom range), `MetricCardDto`, `ConversionFunnelDto`
- [x] Query Services (je 1 pro Domäne, tenant-sicher, reine DQL-Aggregation):
  - `LeadAnalyticsQuery`, `QuoteAnalyticsQuery`, `OrderAnalyticsQuery`
  - `InvoiceAnalyticsQuery`, `PaymentAnalyticsQuery`, `VehicleAnalyticsQuery`
  - `WidgetAnalyticsQuery`, `CommunicationAnalyticsQuery`
- [x] `TenantAnalyticsService` — fasst alle Query-Services zusammen, getOverview/getLeadStats/getQuoteStats/getOrderStats/getInvoiceStats/getPaymentStats/getVehicleStats/getWidgetStats/getCommunicationStats
- [x] `PlatformAnalyticsService` — MRR/ARR/Churn, Subscription-Stats, Revenue über Zeit, Module-Stats, Usage-Stats, API-Stats
- [x] Chart Builder Services (UX Chart.js): `LeadChartBuilder`, `RevenueChartBuilder`, `QuoteChartBuilder`, `VehicleChartBuilder`, `PlatformChartBuilder`
- [x] Entities: `AnalyticsSnapshot` (tenant nullable, scope/metricKey/periodStart/periodEnd/valueJson), `TrackingEvent` (10 Event-Konstanten)
- [x] Live Components:
  - `AnalyticsDashboard` (TenantAdmin) — LiveProps: range, from, to; LiveActions: changeRange, refresh; alle Charts + Stats als Methoden
  - `PlatformAnalyticsDashboard` (SuperAdmin) — LiveProps: range; alle Platform-Kennzahlen
- [x] `AnalyticsController` (TenantAdmin) — Modul-Check, rendert `<twig:AnalyticsDashboard />`
- [x] `AnalyticsExportController` (TenantAdmin) — CSV-Exports (UTF-8 BOM, Semikolon): leads.csv, orders.csv, revenue.csv, vehicles.csv
- [x] `PlatformAnalyticsController` (SuperAdmin) — rendert `<twig:PlatformAnalyticsDashboard />`
- [x] TenantAdmin DashboardController: Analytics-Route + Export-Routen, mini-KPI stats (last 7 days), Analytics-Menüpunkt (modul-gesichert)
- [x] SuperAdmin DashboardController: platform_analytics-Route, Platform-Analytics-Menüpunkt
- [x] Templates: `analytics/index.html.twig`, `analytics/no_module.html.twig`, `components/AnalyticsDashboard.html.twig`, `components/PlatformAnalyticsDashboard.html.twig`, `superadmin/analytics/index.html.twig`
- [x] Stimulus Controllers: `analytics_filter_controller.js`, `copy_to_clipboard_controller.js`
- [x] Migration ausgeführt (analytics_snapshots, tracking_events)
- [x] Demo-Tenant: analytics-Modul aktiviert, DemoTenantFixtures aktualisiert

---

## Phase 5 — Externe Integrationen (offen)

- [ ] Lexoffice-Integration (`LexofficeInvoiceProvider`)
  - [ ] OAuth2-Authentifizierung (API-Key speichern in `InvoiceIntegration.encryptedCredentials`)
  - [ ] Kontakt anlegen/suchen (`externalContactId`)
  - [ ] Rechnung übertragen → externe ID speichern
  - [ ] Status-Sync zurück (Bezahlt-Webhook oder Polling)
  - [ ] Sync-Logs in `InvoiceSyncLog` schreiben
- [ ] SevDesk-Integration (Stub → vollständig)
- [ ] DATEV-Export (CSV-Export aller Rechnungen eines Zeitraums)
- [ ] Integration-Settings UI im TenantAdmin (API-Key eingeben, aktivieren/deaktivieren)

---

## Phase 6 — Kundenportal / E-Mail-Versand (offen)

- [ ] PDF-Rechnung per E-Mail versenden (Symfony Mailer)
- [ ] E-Mail-Template `templates/emails/invoice.html.twig`
- [ ] Angebots-PDF und -Versand analog
- [ ] Öffentlicher Rechnungslink (Token-basiert, kein Login nötig)

---

## Phase 7 — Berichte & Auswertungen (offen)

- [ ] Umsatzübersicht pro Monat / Jahr (Chart)
- [ ] Offene Posten / Mahnwesen
- [ ] Exportfunktion (CSV, Excel)
- [ ] Dashboard-Kacheln für Rechnungsstatus (offen, überfällig, bezahlt)

---

## Phase 8 — Produktivsetzung (offen)

- [ ] `.env.prod` / Secrets-Management
- [ ] Deployment-Skript / CI-Pipeline
- [ ] Backup-Strategie (Datenbank + Uploads)
- [ ] Multi-Tenant-Domain-Routing (Subdomain je Tenant)
- [ ] DSGVO / Datenschutz: Löschkonzept, Datenexport

---

## Technische Schulden / Verbesserungen (offen)

- [ ] `InvoiceProviderResolver` — Provider-Interface definieren und DI-tagged Services auflösen
- [ ] Rechnungs-Storno: Gutschrift-Logik (negative Beträge)
- [ ] Mahnungsautomatismus (Symfony Scheduler / Messenger)
- [ ] Erweiterte Suche / Filter in allen CRUD-Listen
- [ ] API-Endpunkte (JSON) für mobile App oder externe Systeme
- [ ] Automatische Tests (PHPUnit, Pest)

---

## Update 2026-05-01 — Phase 5 (Lexoffice) Fortschritt

- [x] Lexoffice Sync Service (`LexofficeInvoiceSyncService`) implementiert
- [x] Lexoffice API-Client (`LexofficeApiClient`) implementiert
- [x] Invoice-Sync Command (`tuningflow:billing:sync-lexoffice`) implementiert
- [x] Polling-Command für Rücksync (`tuningflow:billing:poll-lexoffice-status`) implementiert
- [x] Health-Command für fehlgeschlagene Syncs (`tuningflow:billing:health-lexoffice-sync`) implementiert
- [x] TenantAdmin Lexoffice-Settings UI (`/app/settings/lexoffice`) implementiert
- [x] Invoice-Action „Lexoffice Sync“ im Admin eingebaut
- [x] TenantAdmin Sync-Log Übersicht (`/app/invoice-sync-log`) inkl. Filter implementiert
- [x] Ops-Doku + Cron-Skript für Polling ergänzt
- [ ] SevDesk-Integration (offen)
- [ ] DATEV-Export (offen)

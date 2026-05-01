> [!WARNING]
> Archivdokument: Dieser Stand ist historisch und kann veraltet sein.  
> Aktuelle Referenzdokumente (Stand 2026-05-01): `STATUS.md`, `TASKS_NEW.md`, `feature.md`, `docs/operations/lexoffice-polling.md`.

# TuningFlow CRM — Projektstand
Stand: 25.04.2026

---

## Übersicht Bauphasen

| Phase | Titel | Status |
|-------|-------|--------|
| 1 | Projektbasis | ✅ Fertig |
| 2 | Superadmin | ✅ Fertig |
| 3 | CRM Core | ✅ Fertig |
| 4 | Rechnungsmodul | ⏳ Offen |
| 5 | Fahrzeugdaten-API | ⏳ Offen |
| 6 | Website Widget | ⏳ Offen |

---

## Phase 1 — Projektbasis ✅

- [x] Symfony 8.0 installiert (PHP 8.4)
- [x] EasyAdmin 5 installiert
- [x] Login (Form-Login mit CSRF, Remember-Me)
- [x] User Entity (`src/Entity/Core/User.php`)
- [x] Tenant Entity (`src/Entity/Core/Tenant.php`)
- [x] Rollen vorbereitet: `ROLE_SUPER_ADMIN`, `ROLE_TENANT_ADMIN`, `ROLE_TENANT_USER`
- [x] Security-Konfiguration (`config/packages/security.yaml`)
- [x] Login-Template (`templates/security/login.html.twig`)
- [x] `.env.local` mit MySQL-Verbindung
- [x] Vollständige Verzeichnisstruktur angelegt
- [x] Datenbank-Migration #1 (15 Tabellen)
- [x] Fixtures: Superadmin-User, 9 Module, 2 Abopakete

**Login-Zugangsdaten (dev):**
- URL: `/login`
- E-Mail: `admin@tuningflow.de`
- Passwort: `admin1234`

---

## Phase 2 — Superadmin ✅

- [x] Superadmin EasyAdmin Dashboard (`/superadmin`)
- [x] Tenant CRUD (`/superadmin/tenant`)
- [x] User CRUD (`/superadmin/user`)
- [x] Module CRUD (`/superadmin/module`)
- [x] SubscriptionPlan CRUD (`/superadmin/subscription-plan`)
- [x] TenantModule-Verwaltung (`/superadmin/tenant-module`)
- [x] Aktivitätslog read-only (`/superadmin/system-log`)
- [x] Dashboard mit Live-Zahlen (Mandanten, Nutzer, Module, Pakete)
- [x] Alle SuperAdmin-CRUD-Controller mit `ROLE_SUPER_ADMIN` abgesichert

---

## Phase 3 — CRM Core ✅

### Enums
- [x] `LeadStatus` (new, contacted, qualified, converted, lost)
- [x] `QuoteStatus` (draft, sent, accepted, rejected, expired)
- [x] `OrderStatus` (pending, in_progress, completed, cancelled)
- [x] `AppointmentStatus` (scheduled, confirmed, completed, cancelled)

### Entities (`src/Entity/CRM/`)
- [x] `Lead.php` — mit tenant_id, LeadStatus, Quelle
- [x] `Customer.php` — mit tenant_id, Adresse, Firma
- [x] `Vehicle.php` — mit tenant_id, Marke, Modell, PS, Nm, VIN, Motorcode
- [x] `Quote.php` — mit tenant_id, QuoteStatus, Netto/Brutto
- [x] `QuoteItem.php` — Position, Menge, Einzelpreis, MwSt
- [x] `Order.php` — mit tenant_id, OrderStatus, Verknüpfung zu Quote
- [x] `Appointment.php` — mit tenant_id, AppointmentStatus, Dauer
- [x] `Note.php` — polymorph (entityType + entityId)
- [x] `FollowUp.php` — mit Fälligkeit, isDone, Zuweisung

### Repositories
- [x] `LeadRepository` — mit `findByTenant()`, `countByTenantAndStatus()`
- [x] `CustomerRepository` — mit `findByTenant()`
- [x] `VehicleRepository` — mit `findByTenant()`
- [x] `QuoteRepository` — mit `findByTenant()`
- [x] `OrderRepository` — mit `findByTenant()`

### Services
- [x] `TenantContext` (`src/Service/Tenant/TenantContext.php`) — liefert Tenant des eingeloggten Users

### TenantAdmin EasyAdmin Dashboard (`/app`)
- [x] Eigenes EasyAdmin-Dashboard für Händler
- [x] `AbstractTenantCrudController` — Basisklasse mit automatischer Tenant-Filterung
- [x] Lead CRUD
- [x] Customer CRUD
- [x] Vehicle CRUD
- [x] Quote CRUD
- [x] Order CRUD
- [x] Appointment CRUD
- [x] Dashboard mit Live-Zahlen + nächste Termine

### Datenbank
- [x] Migration #2 (Spaltenumbenennung `key` → `module_key`)
- [x] Migration #3 (31 SQL-Statements: alle CRM-Tabellen)

---

## Phase 4 — Rechnungsmodul ⏳

### Noch zu erstellen
- [ ] `Invoice.php` (`src/Entity/Billing/`)
- [ ] `InvoiceItem.php`
- [ ] `InvoiceNumberRange.php`
- [ ] `InvoiceIntegration.php`
- [ ] `InvoiceExternalReference.php`
- [ ] `InvoiceSyncLog.php`
- [ ] `InvoiceService.php` (`src/Service/Billing/`)
- [ ] `InvoiceNumberService.php`
- [ ] `InvoicePdfService.php`
- [ ] `InvoiceProviderResolver.php`
- [ ] `LexofficeInvoiceProvider.php` (`src/Service/Billing/Integration/`)
- [ ] `InternalInvoiceProvider.php`
- [ ] `SevDeskInvoiceProvider.php`
- [ ] `InvoiceCrudController.php` (TenantAdmin)
- [ ] PDF-Template (`templates/pdf/invoice.html.twig`)
- [ ] Enum: `InvoiceStatus`, `PaymentStatus`, `InvoiceProvider`

---

## Phase 5 — Fahrzeugdaten-API ⏳

### Noch zu erstellen
- [ ] `ApiVehicleReference.php` (`src/Entity/VehicleData/`)
- [ ] `VehicleApiCache.php`
- [ ] `StageSelection.php`
- [ ] `ServiceType.php`
- [ ] `VehicleApiClient.php` (`src/Service/VehicleData/`)
- [ ] `VehicleDataService.php`
- [ ] `StageDataService.php`
- [ ] `VehicleApiCacheService.php`
- [ ] API-Anbindung: `https://verwaltung.tuningfux.de`
- [ ] Datenübernahme in Lead/Fahrzeug/Angebot

---

## Phase 6 — Website Widget ⏳

### Noch zu erstellen
- [ ] `WidgetConfig.php` (`src/Entity/Widget/`)
- [ ] `WidgetSubmission.php`
- [ ] `WidgetConfigService.php` (`src/Service/Widget/`)
- [ ] `WidgetLeadService.php`
- [ ] `WidgetController.php` (Frontend, Route: `/widget/{tenantSlug}`)
- [ ] `WidgetLeadController.php` (API, Route: `/api/widget/lead`)
- [ ] Widget-Template (`templates/frontend/widget_embed.html.twig`)
- [ ] Widget JS/CSS (`assets/widget/`)

---

## Offene Punkte (phasenübergreifend)

- [x] `CommunicationLog.php` — channel, direction, subject, body
- [ ] API-Controller (`src/Controller/Api/`) — alle leer
- [ ] Frontend-Controller (`src/Controller/Frontend/`) — alle leer
- [ ] E-Mail-Templates (`templates/emails/`) — alle leer
- [ ] `ActivityLogSubscriber` — Logs werden noch nicht automatisch geschrieben
- [ ] `ModuleAccessSubscriber` — Modul-Zugriffsprüfung noch nicht aktiv
- [ ] Assets (Webpack/AssetMapper) — noch kein Build
- [ ] Demo-Tenant Fixtures (`DemoTenantFixtures.php`)

---

## Technischer Stack

| Komponente | Version |
|-----------|---------|
| PHP | 8.4 |
| Symfony | 8.0.8 |
| EasyAdmin | 5.0.6 |
| Doctrine ORM | 3.6.3 |
| MySQL | 8.0 |
| Composer | 2.8.12 |

## Datenbankstruktur (aktuell)

```
Core:       tenants, users, modules, tenant_modules,
            subscription_plans, tenant_subscriptions, activity_logs

CRM:        leads, customers, vehicles, quotes, quote_items,
            orders, appointments, notes, follow_ups
```

# TASK STATUS: Tenant Admin — Module, Paketübersicht & Upgrade Mock-Flow

**Stand:** 2026-05-01  
**Status:** ✅ Umgesetzt (Mock-Flow, ohne echte Zahlung)

## Ergebnis
Die Anforderungen aus dem Addon-Task sind umgesetzt. Der komplette Tenant-Admin-Flow für Modul-/Paketübersicht, Upgrade und Mock-Checkout ist vorhanden.

## Checkliste

### 1. Tenant-Admin Seite
- [x] Route `/app/account/modules`
- [x] Controller `AccountModulesController`
- [x] Template `templates/admin/tenant/account/modules.html.twig`
- [x] Menüpunkt `Mein Paket & Module`

### 2. Inhalte der Seite
- [x] Aktuelles Paket (Status, Intervall, nächste Abrechnung, Preise, Zahlungsstatus)
- [x] Enthaltene Module (inkl. Icon, Kategorie, Status/Quelle)
- [x] Gebuchte Add-ons (inkl. Menge, Preis, Status, Laufzeit)
- [x] Verfügbare Erweiterungen (inkl. Preis, Setup-Gebühr, Abhängigkeiten)
- [x] Limits & Nutzung (Progressbars, Warnstufen)
- [x] CTA-Links `Limit erhöhen` / `Add-on buchen` im Limits-Bereich

### 3. Upgrade / Add-on Mock-Flow
- [x] `GET /app/account/modules/upgrade/{moduleKey}`
- [x] `GET /app/account/modules/checkout/{moduleKey}`
- [x] `POST /app/account/modules/checkout/{moduleKey}/confirm`
- [x] Aktivierung über `TenantModule` (Source=Addon, Active)
- [x] `TenantAddon` wird erzeugt/gepflegt
- [x] Subscription-Repricing
- [x] ActivityLog + Success Message

### 4. Paket-Upgrade Mock-Flow
- [x] `GET /app/account/modules/change-plan/{planKey}`
- [x] `GET /app/account/modules/change-plan/{planKey}/checkout`
- [x] `POST /app/account/modules/change-plan/{planKey}/confirm`
- [x] Planwechsel inkl. Snapshot-Update und Modulsync
- [x] Draft-Rechnung optional
- [x] ActivityLog

### 5. Mock-Rechnung / Draft
- [x] `PlatformInvoice` als `draft`
- [x] `paymentStatus=open`
- [x] `provider=internal`
- [x] Notes: Demo-Checkout
- [x] Positionen: Monatsbetrag + Setup-Gebühr (MVP)

### 6. Services
- [x] `AccountModuleOverviewService`
- [x] `MockCheckoutService`

## Relevante Dateien
- `src/Controller/Admin/TenantAdmin/AccountModulesController.php`
- `src/Controller/Admin/TenantAdmin/DashboardController.php`
- `src/Service/PlatformBilling/AccountModuleOverviewService.php`
- `src/Service/PlatformBilling/MockCheckoutService.php`
- `templates/admin/tenant/account/modules.html.twig`
- `templates/admin/tenant/account/upgrade.html.twig`
- `templates/admin/tenant/account/checkout.html.twig`
- `templates/admin/tenant/account/change_plan.html.twig`

## Hinweis
Der Checkout ist bewusst ein **Mock-Flow**. Echte Zahlungsabwicklung (Stripe/PayPal/SEPA) ist nicht Teil dieser Umsetzung.

## Ergänzende Spezifikation
- Mehrsprachigkeit als System-Feature (MVP + Architektur + Datenmodell + Fallback):
  - [MULTILINGUAL_ARCHITECTURE.md](/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/public/docs/MULTILINGUAL_ARCHITECTURE.md)

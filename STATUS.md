# Projektstatus – TuningFlow CRM

**Stand:** 2026-05-01  
**Pfad:** `/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de`

## Kurzfazit
Der Projektstand ist stabil und deutlich weiter als initial dokumentiert: Smoke-Tests sind vorhanden, Git ist initialisiert, und Phase 5 (Lexoffice) ist als erster End-to-End-Strang inkl. Sync-Log, Polling und Admin-UI umgesetzt.

## Umsetzungsstand
- Phasen 1, 2, 3, 3.5, 4, 4.5, 6, 7, 8, 9: umgesetzt.
- Phase 5 (Externe Integrationen): begonnen und priorisiert (Lexoffice-Teil umgesetzt).

## Neu seit letztem Status
- Smoke-Tests ergänzt (`tests/Smoke/*`), PHPUnit jetzt ausführbar.
- Git-Repository initialisiert (`main`).
- Lexoffice E2E-Sync aufgebaut:
  - Sync-Service + API-Client
  - Sync-Action im Rechnungs-CRUD
  - Integrationseinstellungen im TenantAdmin
  - Polling-Command für Rücksync
  - Health-Command für Fehlerübersicht
  - Sync-Logs als eigene Admin-Liste
  - Cron-/systemd-Betriebsdoku

## Technischer Ist-Check
- PHP: `8.4.16`
- Symfony: `8.0.8`
- PHPUnit: **OK** (`4 tests, 6 assertions`)
- Routing: Lexoffice-Routen und Sync-Log-Routen vorhanden
- Billing-Commands vorhanden:
  - `tuningflow:billing:sync-lexoffice`
  - `tuningflow:billing:poll-lexoffice-status`
  - `tuningflow:billing:health-lexoffice-sync`

## Offene Punkte (priorisiert)
1. SevDesk-Integration
2. DATEV-Export
3. Optional Webhook-Variante zusätzlich zum Polling

## Betriebsnotiz
Empfohlene Polling-Frequenz Lexoffice: alle 15 Minuten (siehe `docs/operations/lexoffice-polling.md`).

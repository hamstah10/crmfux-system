> [!WARNING]
> Archivdokument: Dieser Stand ist historisch und kann veraltet sein.  
> Aktuelle Referenzdokumente (Stand 2026-05-01): `STATUS.md`, `TASKS_NEW.md`, `feature.md`, `docs/operations/lexoffice-polling.md`.

Ja, genau. Der Stand ist gut — aber jetzt muss aus der groben Phasenliste eine wirklich detaillierte Entwickler-Struktur werden.

Der aktuelle Kern ist schon sauber: Projektbasis, Superadmin und CRM-Core sind fertig. Laut Konzept ist der Ablauf weiterhin: Lead → Kunde → Fahrzeug → Angebot → Auftrag → Termin → Rechnung → Zahlungsstatus, und das System bleibt modular mit Rechnungen, API-Fahrzeugdaten, Website-Konfigurator, Zahlungen, Kommunikation und später File-Upload.  ￼

Jetzt würde ich nicht einfach „Phase 4 Rechnungen“ bauen, sondern erst den vorhandenen Core fachlich abrunden, damit Rechnungen, API und Widget später sauber andocken.

⸻

Nächster sinnvoller Schritt

Phase 3.5 — CRM Core vertiefen und produktreif machen

Bevor Phase 4 startet, würde ich eine Zwischenphase machen:

Phase 3.5 — CRM Core Detailausbau

Warum?

Weil aktuell die Entities und CRUDs stehen, aber ein richtiges CRM braucht noch:

saubere Detailseiten
Aktionen zwischen Entitäten
Lead → Kunde konvertieren
Angebot → Auftrag erstellen
Notizen/Follows-ups überall sichtbar
Zahlungsstatus sauber am Auftrag
Mandantenprüfung überall
ModuleAccessSubscriber aktiv
ActivityLog automatisch

Sonst hast du zwar Tabellen, aber noch keinen echten Workflow.

⸻

Phase 3.5 — Detailausbau CRM Core

Ziel

Aus dem bisherigen CRUD-System wird ein echter Chiptuning-CRM-Workflow.

Nicht nur:

Lead anlegen
Kunde anlegen
Fahrzeug anlegen
Angebot anlegen

Sondern:

Lead qualifizieren
Lead in Kunde umwandeln
Fahrzeug übernehmen
Angebot aus Lead erstellen
Angebot annehmen
Auftrag erzeugen
Termin planen
Follow-up setzen
Zahlungsstatus verfolgen

⸻

1. Lead Detailseite erweitern

Aktueller Zustand

Lead CRUD existiert.

Soll

Jeder Lead bekommt eine starke Detailseite.

Anzeigen

Kundendaten
Fahrzeugdaten
gewünschte Stage
gewünschter Service
Lead-Quelle
Status
Priorität
Notizen
Follow-ups
zugehörige Angebote
Aktivitätsverlauf

Aktionen

Lead kontaktieren
Follow-up setzen
Notiz hinzufügen
Lead qualifizieren
Angebot erstellen
In Kunde umwandeln
Lead als verloren markieren

Neue Felder sinnvoll

priority
budget
preferredContactMethod
lastContactAt
nextFollowUpAt
lostReason
convertedAt
convertedCustomer
convertedVehicle

⸻

2. Lead → Kunde konvertieren

Das ist extrem wichtig.

Button

Lead in Kunde umwandeln

Ablauf

Beim Klick:

1. Customer aus Lead-Daten erstellen
2. Vehicle aus Lead-Fahrzeugdaten erstellen
3. Lead mit Customer und Vehicle verknüpfen
4. LeadStatus auf converted setzen
5. ActivityLog schreiben
6. Weiterleitung zur Kunden-Detailseite

Ergebnis

Der Händler muss Kundendaten nicht doppelt eingeben.

⸻

3. Kunde Detailseite erweitern

Anzeigen

Stammdaten
Fahrzeuge
Leads
Angebote
Aufträge
Termine
Rechnungen später
Notizen
Follow-ups
Kommunikation

Aktionen

Fahrzeug hinzufügen
Angebot erstellen
Termin erstellen
Notiz hinzufügen
Follow-up setzen

Wichtig

Kunden sind nicht nur CRUD-Datensätze, sondern die zentrale Akte.

⸻

4. Fahrzeug Detailseite erweitern

Die Fahrzeugakte ist dein branchenspezifischer Vorteil.

Anzeigen

Kunde
Marke
Modell
Baureihe
Motor
Motorcode
Baujahr
VIN/FIN
Kennzeichen
Kilometerstand
Getriebe
Kraftstoff
Serienleistung PS/Nm
Stage-Leistung PS/Nm
gewünschte Stage
gewünschter Service
Angebote
Aufträge
Termine
Notizen

Aktionen

Angebot für Fahrzeug erstellen
Auftrag erstellen
Termin planen
Notiz hinzufügen

Neue Felder sinnvoll

generation
engineDisplacement
ecuType
gearboxType
emissionStandard
fuelType
stockHp
stockNm
tunedHp
tunedNm
stage
serviceType

⸻

5. Angebot Detailseite erweitern

Anzeigen

Kunde
Fahrzeug
Positionen
Netto
MwSt.
Brutto
Status
Gültigkeit
Notizen
Aktivität

Aktionen

Position hinzufügen
Angebot senden
Als gesehen markieren
Angebot annehmen
Angebot ablehnen
Auftrag erstellen
PDF später vorbereiten

Wichtig

Ein angenommenes Angebot muss automatisch einen Auftrag erzeugen können.

⸻

6. Angebot → Auftrag erstellen

Button

Auftrag aus Angebot erstellen

Ablauf

1. Prüfen, ob Quote accepted ist
2. Order aus Quote erstellen
3. Customer übernehmen
4. Vehicle übernehmen
5. QuoteItems als Auftragspositionen übernehmen oder referenzieren
6. OrderStatus auf pending setzen
7. PaymentStatus auf open setzen
8. ActivityLog schreiben

Ergebnis

Keine doppelte Eingabe.

⸻

7. Auftrag Detailseite erweitern

Das ist später die Basis für Rechnungen.

Anzeigen

Kunde
Fahrzeug
Angebot
Auftragsstatus
Zahlungsstatus
Termin
Positionen
Preis
Notizen
Follow-ups
Rechnungen später

Aktionen

Termin planen
Status ändern
Zahlungsstatus ändern
Notiz hinzufügen
Rechnung erstellen später
Auftrag abschließen

Neue Felder sinnvoll

paymentStatus
scheduledAt
completedAt
cancelledAt
cancellationReason
assignedUser
internalNotes
customerNotes

⸻

8. Terminverwaltung verbessern

Termin sollte verknüpfbar sein mit

Lead
Customer
Vehicle
Order
Assigned User

Terminarten

Beratung
Telefonat
Fahrzeugannahme
Chiptuning-Termin
Probefahrt
Nachkontrolle
Sonstiges

Dashboard-Anzeige

Heute
Morgen
Überfällig
Diese Woche

⸻

9. Notizen systemweit nutzbar machen

Du hast Note.php polymorph. Das ist gut.

Jetzt brauchst du UI-Aktionen:

Notiz an Lead
Notiz an Kunde
Notiz an Fahrzeug
Notiz an Angebot
Notiz an Auftrag

Felder

tenant
entityType
entityId
author
content
isInternal
createdAt
updatedAt

Wichtig

Interne Notizen später trennen von Kundennotizen.

⸻

10. Follow-ups produktiv machen

Follow-ups sind im CRM Gold wert.

Anzeigen

Im Dashboard:

Überfällige Follow-ups
Heute fällig
Diese Woche fällig

Aktionen

Als erledigt markieren
Verschieben
Notiz hinzufügen
Kunde öffnen
Lead öffnen

Felder ergänzen

title
description
dueAt
completedAt
assignedUser
entityType
entityId
priority
isDone

⸻

11. CommunicationLog erstellen

Der steht noch offen und sollte jetzt kommen.

Entity: CommunicationLog

tenant
customer nullable
lead nullable
vehicle nullable
quote nullable
order nullable
channel
direction
subject
message
status
sentAt
createdBy
createdAt

Channels

email
phone
whatsapp
sms
internal

Direction

incoming
outgoing
internal

Damit kannst du später WhatsApp und E-Mail sauber anbinden.

⸻

12. ActivityLogSubscriber aktivieren

Das ist wichtig für Superadmin und CRM-Verlauf.

Loggen bei

Lead erstellt
Lead geändert
Lead konvertiert
Kunde erstellt
Fahrzeug erstellt
Angebot erstellt
Angebot angenommen
Auftrag erstellt
Status geändert
Zahlungsstatus geändert
Termin erstellt
Follow-up erledigt

ActivityLog Felder

tenant
user
action
entityType
entityId
message
oldValue json nullable
newValue json nullable
ipAddress nullable
userAgent nullable
createdAt

⸻

13. ModuleAccessSubscriber aktivieren

Da du ein modulares SaaS baust, muss das jetzt rein.

Aufgabe

Wenn ein Händler ein Modul nicht aktiv hat, darf er die Route nicht nutzen.

Beispiele:

/app/invoice nur wenn billing aktiv
/app/widget nur wenn website_widget aktiv
/app/vehicle-api nur wenn vehicle_api aktiv
/app/payments nur wenn payments aktiv

CRM Core

crm_core ist Pflicht und immer aktiv.

⸻

14. Tenant-Sicherheit prüfen

Du hast AbstractTenantCrudController. Sehr gut.

Jetzt testen:

Tenant A darf keine Daten von Tenant B sehen
Tenant A darf keine fremden IDs über URL öffnen
Tenant User darf nicht in /superadmin
Superadmin darf alle Tenants sehen

Wichtig

Nicht nur Listen filtern. Auch Detail/Edit/Delete müssen tenant-sicher sein.

⸻

Dann erst Phase 4: Rechnungsmodul

Wenn Phase 3.5 sauber ist, wird Phase 4 viel einfacher.

Denn Rechnung aus Auftrag braucht:

Customer
Vehicle
Order
QuoteItems oder OrderItems
PaymentStatus
Tenant
Module billing aktiv

⸻

Phase 4 — Rechnungsmodul detailliert

Ziel

Der Händler kann aus einem Auftrag eine Rechnung erstellen.

Lexoffice ist dabei nur eine Option im Rechnungsmodul, nicht das Hauptmodul.

⸻

4.1 Neue Enums

InvoiceStatus

Werte:

draft
created
sent
paid
overdue
cancelled
error
PaymentStatus

Werte:

open
deposit_paid
partially_paid
paid
cancelled
refunded
InvoiceProvider

Werte:

internal
lexoffice
sevdesk
datev_export
InvoiceSyncStatus

Werte:

not_synced
pending
synced
failed

⸻

4.2 Entity: Invoice

id
tenant
customer
vehicle nullable
order nullable
quote nullable
provider
status
paymentStatus
syncStatus
invoiceNumber nullable
invoiceDate
dueDate nullable
netAmount
taxAmount
grossAmount
currency default EUR
customerNameSnapshot
customerEmailSnapshot
customerAddressSnapshot
vehicleSnapshot json nullable
notes nullable
termsText nullable
footerText nullable
createdBy
createdAt
updatedAt

Warum Snapshots?

Damit sich eine alte Rechnung nicht verändert, wenn der Kunde später seine Adresse ändert.

⸻

4.3 Entity: InvoiceItem

id
invoice
title
description nullable
quantity
unitPriceNet
taxRate
totalNet
totalTax
totalGross
sortOrder
createdAt
updatedAt

⸻

4.4 Entity: InvoiceNumberRange

id
tenant
prefix
nextNumber
suffix nullable
year
padding
isActive
createdAt
updatedAt

Beispiel:

RE-2026-0001

⸻

4.5 Entity: InvoiceIntegration

Allgemein, nicht nur Lexoffice.

id
tenant
provider
status
encryptedCredentials
settingsJson
lastSuccessAt
lastErrorAt
lastErrorMessage
createdAt
updatedAt

Provider:

lexoffice
sevdesk
datev_export

⸻

4.6 Entity: InvoiceExternalReference

id
invoice
provider
externalInvoiceId nullable
externalContactId nullable
externalDocumentId nullable
externalUrl nullable
syncStatus
lastSyncedAt nullable
createdAt
updatedAt

⸻

4.7 Entity: InvoiceSyncLog

id
tenant
invoice nullable
provider
action
status
requestPayload nullable
responsePayload nullable
errorMessage nullable
createdAt

⸻

4.8 Services

InvoiceService

Aufgaben:

createInvoiceFromOrder()
calculateTotals()
changeStatus()
markAsPaid()
cancelInvoice()

InvoiceNumberService

Aufgaben:

generateNextInvoiceNumber()
reserveNumber()
formatNumber()

InvoicePdfService

Aufgaben:

renderInvoiceHtml()
generatePdf()
storePdf()
returnPdfResponse()

InvoiceProviderResolver

Aufgaben:

resolve provider internal/lexoffice/sevdesk
prüfen ob Integration aktiv
fallback auf internal

InternalInvoiceProvider

Aufgaben:

interne Rechnung erstellen
PDF erzeugen
lokale Invoice aktualisieren

LexofficeInvoiceProvider

Nur vorbereiten oder als Stub.

Aufgaben später:

Kontakt suchen/erstellen
Rechnung übertragen
externe ID speichern
SyncLog schreiben
Fehler behandeln

SevDeskInvoiceProvider

Nur Stub.

⸻

4.9 TenantAdmin InvoiceCrudController

Liste

Spalten:

Rechnungsnummer
Kunde
Fahrzeug
Auftrag
Status
Zahlungsstatus
Brutto
Fällig am
Provider
Erstellt am

Detail

Bereiche:

Rechnungsdaten
Kunde
Fahrzeug
Positionen
Beträge
Zahlungsstatus
Provider/Integration
Sync-Status

Aktionen

Rechnung aus Auftrag erstellen
PDF anzeigen
Als gesendet markieren
Als bezahlt markieren
Stornieren
Sync erneut versuchen

⸻

4.10 PDF-Template

Pfad:

templates/pdf/invoice.html.twig

Inhalt:

Logo
Händlerdaten
Kundendaten
Rechnungsnummer
Rechnungsdatum
Fälligkeitsdatum
Fahrzeugdaten
Positionen
Netto
MwSt
Brutto
Zahlungshinweis
Footer

⸻

Phase 5 — Fahrzeugdaten-API detailliert

Erst nach Rechnungen oder parallel als separates Modul.

Ziel

Fahrzeugdaten kommen per API und können in Leads, Fahrzeuge, Angebote und Aufträge übernommen werden.

⸻

Entity: ApiVehicleReference

tenant
vehicle
externalVehicleId
externalBrandId
externalModelId
externalEngineId
source
rawData json
createdAt
updatedAt

Entity: VehicleApiCache

tenant nullable
cacheKey
endpoint
paramsHash
responseJson
expiresAt
createdAt

Entity: StageSelection

tenant
vehicle nullable
lead nullable
quote nullable
stageName
stockHp
stockNm
tunedHp
tunedNm
priceNet
priceGross
rawData json
createdAt

Entity: ServiceType

tenant nullable
name
key
description
isActive
sortOrder

⸻

Phase 6 — Website Widget detailliert

Ziel

Der Händler kann ein Formular oder einen Konfigurator auf seiner Website einbinden.

Entity: WidgetConfig

tenant
isActive
title
subtitle
primaryColor
buttonText
successMessage
allowedDomains json
logoUrl nullable
collectPhone
collectVin
collectLicensePlate
createdAt
updatedAt

Entity: WidgetSubmission

tenant
widgetConfig
lead nullable
payload json
sourceUrl nullable
ipAddress nullable
userAgent nullable
createdAt

Routes

GET /widget/{tenantSlug}
POST /api/widget/lead

⸻

Jetzt konkrete nächste Taskliste für Codex

# TASK: TuningFlow Phase 3.5 — CRM Core Detailausbau
## Projektstand — Stand 2026-04-25
Phase 1 Projektbasis: ✅ FERTIG
Phase 2 Superadmin: ✅ FERTIG
Phase 3 CRM Core Entities/Repositories/Services/CRUDs: ✅ FERTIG
Phase 3.5 CRM Core Detailausbau: ✅ FERTIG (15/15)
Phase 4 Rechnungsmodul: ⬜ OFFEN
Phase 5 Fahrzeugdaten-API: ⬜ OFFEN
Phase 6 Website Widget: ⬜ OFFEN

## Ziel
Implementiere Phase 3.5: CRM Core Detailausbau für TuningFlow, ein Multi-Tenant CRM für Chiptuning-Händler.
Der Workflow soll sein:
Lead -> Kunde -> Fahrzeug -> Angebot -> Auftrag -> Termin -> Rechnung später.
## Wichtig
- Symfony 8.0
- PHP 8.4
- EasyAdmin 5
- Multi-Tenant über tenant_id
- Superadmin darf alles sehen
- Tenant-User sehen nur eigene Daten
- File-Upload ist NICHT Teil dieser Phase
- Rechnungen sind NICHT Teil dieser Phase, aber vorbereiten
- Fahrzeugdaten-API ist NICHT Teil dieser Phase, aber Felder vorbereiten
---
## ✅ 1. Lead Detailseite erweitern
FERTIG. Felder ergänzt:
- priority, budget, preferredContactMethod, lastContactAt, nextFollowUpAt
- lostReason, convertedAt, convertedCustomer, convertedVehicle
LeadCrudController hat Aktionen:
- "In Kunde umwandeln" (linkToCrudAction, displayIf !isConverted)
- "Als verloren markieren" (displayIf !Lost && !Converted)
---
## ✅ 2. LeadConversionService erstellen
FERTIG. src/Service/CRM/LeadConversionService.php
Methode convertLeadToCustomer(Lead, User): Customer
Erstellt Customer + Vehicle, verknüpft Lead, schreibt ActivityLog, leitet zu Kunden-Detail weiter.
---
## ✅ 3. Customer Detailseite erweitern
FERTIG. CustomerCrudController hat:
- Detail-Seite mit Fahrzeug-Zähler
- Detail-Link auf Index-Seite
- Aktion "Termin anlegen" auf Detail-Seite (AdminUrlGenerator → AppointmentCrudController::NEW)
- AdminUrlGenerator korrekt injiziert
---
## ✅ 4. Vehicle Detailseite erweitern
FERTIG. Vehicle-Entity hat alle neuen Felder:
- generation, mileage, engineDisplacement, gearboxType, ecuType, emissionStandard
- tunedHp, tunedNm, stage, serviceType
VehicleCrudController zeigt alle Felder gruppiert (Identifikation, Technik, Serie, Tuning).
Detail-Link auf Index-Seite.
---
## ✅ 5. Quote Detailseite erweitern
FERTIG. QuoteCrudController hat:
- Aktion "Auftrag erstellen" → createOrderFromQuote (INDEX + DETAIL)
- Aktion "Als versendet markieren" → markAsSent (nur wenn Draft)
- totalNet/totalGross auf Index und Detail sichtbar
- OrderCreationService injiziert
---
## ✅ 6. OrderCreationService erstellen
FERTIG. src/Service/CRM/OrderCreationService.php
Methode createOrderFromQuote(Quote, User): Order
Setzt QuoteStatus=Accepted, erstellt Order mit AU-YYYY-XXXX Nummer, übernimmt Preisfelder, schreibt ActivityLog.
---
## ✅ 7. Order Detailseite erweitern
FERTIG. Order-Entity hat alle neuen Felder:
- paymentStatus (PaymentStatus enum), scheduledAt, completedAt, cancelledAt
- cancellationReason, assignedUser, internalNotes, customerNotes
OrderCrudController hat Workflow-Aktionen:
- "In Bearbeitung" (Pending → InProgress)
- "Abschließen" (InProgress → Completed, setzt completedAt)
- "Stornieren" (→ Cancelled, setzt cancelledAt)
- "Als bezahlt markieren" (paymentStatus → Paid)
Zahlungsstatus-Badge mit allen PaymentStatus-Werten.
---
## ✅ 8. Appointment verbessern
FERTIG. Appointment-Entity hat:
- lead, order, assignedUser Relationen
- AppointmentType Enum (consultation, phone_call, vehicle_dropoff, tuning_appointment, test_drive, follow_up_check, other)
AppointmentCrudController hat:
- type als Badge-Feld
- lead/order/assignedUser auf Formularen
- Aktionen: Bestätigen, Abschließen, Absagen
---
## ✅ 9. Note UI produktiv machen
FERTIG. NoteRepository + NoteCrudController erstellt.
- Filtert nach Tenant (AbstractTenantCrudController)
- createEntity() liest ?entityType= und ?entityId= aus Query-Params (Direktverlinkung)
- Autor wird automatisch aus eingeloggtem User gesetzt
- Menüpunkt "Notizen" unter Aktivität in der Sidebar
- NoteRepository::findForEntity(Tenant, type, id) für spätere Inline-Anzeige
---
## ✅ 10. FollowUp UI produktiv machen
FERTIG. FollowUpRepository + FollowUpCrudController erstellt.
- FollowUpRepository: countOverdue(), countDueToday(), findDueToday(), findOpenByTenant()
- FollowUpCrudController: Aktion "Erledigt" (#[AdminRoute]), Badge-Prioritäten, Sort nach dueAt
- Dashboard: 6 Stat-Karten (Leads, Kunden, Angebote, Aufträge, Termine heute, Follow-ups)
- Dashboard-Listen: Nächste Termine + Fällige Follow-ups (2-spaltig)
- Menüpunkt "Follow-ups" unter Aktivität in der Sidebar
---
## ✅ 11. CommunicationLog Entity erstellen
FERTIG. src/Entity/CRM/CommunicationLog.php existiert mit:
- customer, lead, vehicle, quote, order Relationen
- channel, direction, subject, message, status
- sentAt, createdBy (User)
Migration wurde ausgeführt.
---
## ✅ 12. ActivityLogSubscriber aktivieren
FERTIG. src/EventSubscriber/ActivityLogSubscriber.php
Loggt postPersist + postUpdate für: Lead, Customer, Vehicle, Quote, Order, Appointment.
In services.yaml mit doctrine.event_listener Tags registriert.
---
## ✅ 13. ModuleAccessSubscriber aktivieren
FERTIG. src/EventSubscriber/ModuleAccessSubscriber.php
Prüft Modul-Zugriff für /app/invoice, /app/vehicle-api, /app/widget, /app/payment, /app/communication.
Superadmin bypass aktiv. Redirect mit ?module_required=xyz bei fehlendem Modul.
---
## ✅ 14. Tenant-Sicherheit prüfen
FERTIG. AbstractTenantCrudController überschreibt detail(), edit(), delete().
- denyIfWrongTenant() prüft entity.getTenant().getId() gegen aktuellen Tenant
- Superadmin (ROLE_SUPER_ADMIN) wird ausgenommen
- AccessDeniedException bei Mismatch
- UUID-Vergleich via toRfc4122()
---
## ✅ 15. Dashboard verbessern
FERTIG. Dashboard zeigt 6 Stat-Karten:
- Leads gesamt (+ neu), Kunden (+ Fahrzeuge), Offene Angebote
- Offene Aufträge (+ unbezahlt), Termine heute, Follow-ups (+ überfällig-Warnung)
2-spaltige Listen: Nächste Termine + Fällige Follow-ups
---
## Akzeptanzkriterien — Status
- ✅ Ein Lead kann in Kunde + Fahrzeug umgewandelt werden.
- ✅ Aus einem Angebot kann ein Auftrag erstellt werden.
- ✅ Lead-, Angebots-, Auftrags-, Termin-Detailseiten mit Workflow-Aktionen.
- ✅ Notizen können an mehrere Entitätstypen gehängt werden (NoteCrudController).
- ✅ Follow-ups erscheinen im Dashboard.
- ✅ CommunicationLog Entity existiert.
- ✅ ActivityLog wird automatisch geschrieben.
- ✅ Modulzugriff wird geprüft.
- ✅ Tenant-Daten sicher getrennt (Index-Filter + Detail/Edit/Delete-Check).
- ✅ Auftrag ist für Rechnungsmodul vorbereitet (paymentStatus, totals).
- ✅ Superadmin: Module-Verwaltung per Mehrfachauswahl pro Tenant.
- ✅ #[AdminRoute] auf allen Custom CRUD Actions gesetzt.

⸻

Danach Task für Phase 4

Erst wenn Phase 3.5 fertig ist, gibst du Codex diese Phase:

# TASK: TuningFlow Phase 4 — Rechnungsmodul
## Ziel
Implementiere das optionale Rechnungsmodul für TuningFlow.
Rechnungen sind ein aktivierbares Modul pro Tenant.
Lexoffice ist nur eine optionale Integration innerhalb des Rechnungsmoduls.
## Entities erstellen
### Invoice
- tenant
- customer
- vehicle nullable
- order nullable
- quote nullable
- provider
- status
- paymentStatus
- syncStatus
- invoiceNumber nullable
- invoiceDate
- dueDate nullable
- netAmount
- taxAmount
- grossAmount
- currency default EUR
- customerNameSnapshot
- customerEmailSnapshot
- customerAddressSnapshot
- vehicleSnapshot json nullable
- notes nullable
- termsText nullable
- footerText nullable
- createdBy
- createdAt
- updatedAt
### InvoiceItem
- invoice
- title
- description nullable
- quantity
- unitPriceNet
- taxRate
- totalNet
- totalTax
- totalGross
- sortOrder
- createdAt
- updatedAt
### InvoiceNumberRange
- tenant
- prefix
- nextNumber
- suffix nullable
- year
- padding
- isActive
- createdAt
- updatedAt
### InvoiceIntegration
- tenant
- provider
- status
- encryptedCredentials
- settingsJson
- lastSuccessAt nullable
- lastErrorAt nullable
- lastErrorMessage nullable
- createdAt
- updatedAt
### InvoiceExternalReference
- invoice
- provider
- externalInvoiceId nullable
- externalContactId nullable
- externalDocumentId nullable
- externalUrl nullable
- syncStatus
- lastSyncedAt nullable
- createdAt
- updatedAt
### InvoiceSyncLog
- tenant
- invoice nullable
- provider
- action
- status
- requestPayload nullable
- responsePayload nullable
- errorMessage nullable
- createdAt
## Enums
- InvoiceStatus: draft, created, sent, paid, overdue, cancelled, error
- PaymentStatus: open, deposit_paid, partially_paid, paid, cancelled, refunded
- InvoiceProvider: internal, lexoffice, sevdesk, datev_export
- InvoiceSyncStatus: not_synced, pending, synced, failed
## Services
- InvoiceService
- InvoiceNumberService
- InvoicePdfService
- InvoiceProviderResolver
- InternalInvoiceProvider
- LexofficeInvoiceProvider as stub
- SevDeskInvoiceProvider as stub
## UI
TenantAdmin InvoiceCrudController erstellen.
Funktionen:
- Rechnung aus Auftrag erstellen
- Rechnung manuell erstellen
- PDF anzeigen
- Status ändern
- Zahlungsstatus ändern
- Als bezahlt markieren
- Stornieren
- Sync erneut versuchen, wenn externer Provider aktiv ist
## PDF
Template:
templates/pdf/invoice.html.twig
Muss anzeigen:
- Händlerdaten
- Kundendaten
- Rechnungsnummer
- Rechnungsdatum
- Fälligkeitsdatum
- Fahrzeugdaten
- Positionen
- Netto
- MwSt
- Brutto
- Zahlungshinweis
- Footer
## Modulprüfung
Alle Rechnungsrouten nur zugänglich, wenn Tenant-Modul billing aktiv ist.
## Akzeptanzkriterien
- Billing-Modul kann pro Tenant aktiviert werden.
- Tenant sieht Rechnungen nur von sich.
- Aus einem Auftrag kann eine Rechnung erstellt werden.
- Rechnung bekommt Nummer aus Nummernkreis.
- Positionen berechnen Netto, MwSt und Brutto.
- PDF kann erzeugt/angezeigt werden.
- Lexoffice ist vorbereitet, aber nicht Pflicht.

⸻

Meine Empfehlung

Mach jetzt nicht direkt Phase 5 oder 6.

Die Reihenfolge sollte jetzt sein:

1. Phase 3.5 CRM Core Detailausbau
2. Phase 4 Rechnungsmodul intern
3. Lexoffice-Option innerhalb Rechnungsmodul
4. Phase 5 Fahrzeugdaten-API
5. Phase 6 Website Widget

Damit baust du kein loses Admin-System, sondern ein echtes Produkt.
> [!WARNING]
> Archivdokument: Dieser Stand ist historisch und kann veraltet sein.  
> Aktuelle Referenzdokumente (Stand 2026-05-01): `STATUS.md`, `TASKS_NEW.md`, `feature.md`, `docs/operations/lexoffice-polling.md`.

# TASK: TuningFlow Phase 4.5 — Entity Detailausbau / Stammdaten professionalisieren

## Projektstand

TuningFlow CRM ist ein Multi-Tenant CRM für Chiptuning-Händler.

Fertig:
- Phase 1 Projektbasis
- Phase 2 Superadmin
- Phase 3 CRM Core
- Phase 4 Rechnungsmodul

Jetzt sollen die Entities detaillierter und produktionsnäher werden.

## Ziel

Erweitere die wichtigsten Entities um vollständige Geschäfts-, Kontakt-, Steuer-, Fahrzeug-, Angebots-, Auftrags- und Rechnungsdaten.

Das System soll später sauber funktionieren für:
- Angebote
- Aufträge
- Rechnungen
- PDF-Dokumente
- Lexoffice-Integration
- Website Widget
- Mandantenfähigkeit
- internationale Händler
- Währungen
- Steuerlogik

---

## 1. Tenant Entity erweitern

Datei:
src/Entity/Core/Tenant.php

Ergänze folgende Felder:

### Firmendaten
- companyName nullable
- legalName nullable
- tradeName nullable

### Ansprechpartner
- contactPersonFirstName nullable
- contactPersonLastName nullable
- contactPersonPosition nullable

### Kontakt
- email nullable
- phone nullable
- mobile nullable
- website nullable

### Adresse
- street nullable
- houseNumber nullable
- addressLine2 nullable
- postalCode nullable
- city nullable
- state nullable
- country default "DE"

### Steuerdaten
- taxNumber nullable
- vatId nullable
- commercialRegister nullable
- commercialRegisterNumber nullable
- isVatEnabled boolean default true
- defaultVatRate decimal 5,2 default 19.00

### Sprache / Währung / Zeit
- defaultCurrency default "EUR"
- defaultLocale default "de_DE"
- timezone default "Europe/Berlin"

### E-Mail-Adressen
- invoiceEmail nullable
- supportEmail nullable
- notificationEmail nullable

### Branding
- logoPath nullable
- primaryColor nullable
- secondaryColor nullable

### Bankdaten
- bankName nullable
- iban nullable
- bic nullable
- accountHolder nullable

### Rechnungsstandard
- invoicePrefix default "RE"
- invoiceFooterText nullable
- invoicePaymentTerms nullable
- defaultPaymentDueDays integer default 7

Stelle sicher:
- Getter/Setter erstellen
- Migration erstellen
- EasyAdmin TenantCrudController anpassen
- Felder in sinnvolle Sections gruppieren

Sections:
- Allgemein
- Ansprechpartner
- Adresse
- Steuerdaten
- Rechnung
- Bankdaten
- Branding
- System

---

## 2. User Entity erweitern

Datei:
src/Entity/Core/User.php

Ergänze:

- firstName nullable
- lastName nullable
- phone nullable
- mobile nullable
- position nullable
- avatarPath nullable
- locale default "de_DE"
- timezone default "Europe/Berlin"
- isActive boolean default true
- lastLoginAt nullable

Passe UserCrudController an.

---

## 3. Customer Entity erweitern

Datei:
src/Entity/CRM/Customer.php

Ergänze:

- customerNumber nullable
- customerType default "private"
- salutation nullable
- firstName nullable
- lastName nullable
- companyName nullable
- contactPerson nullable
- email nullable
- phone nullable
- mobile nullable
- street nullable
- houseNumber nullable
- addressLine2 nullable
- postalCode nullable
- city nullable
- state nullable
- country default "DE"
- taxNumber nullable
- vatId nullable
- preferredContactMethod nullable
- notes nullable
- tags json nullable

CustomerType Werte:
- private
- business
- dealer
- partner

PreferredContactMethod Werte:
- phone
- email
- whatsapp
- sms

Passe CustomerCrudController an.

---

## 4. Lead Entity erweitern

Datei:
src/Entity/CRM/Lead.php

Ergänze:

- leadNumber nullable
- sourceDetail nullable
- campaign nullable
- referrerUrl nullable
- salutation nullable
- firstName nullable
- lastName nullable
- companyName nullable
- mobile nullable
- preferredContactMethod nullable
- street nullable
- houseNumber nullable
- postalCode nullable
- city nullable
- country default "DE"
- vehicleGeneration nullable
- vehicleYear nullable
- vehicleFuelType nullable
- vehicleGearbox nullable
- vehicleVin nullable
- vehicleLicensePlate nullable
- vehicleMileage integer nullable
- requestedStage nullable
- requestedService nullable
- budget decimal 10,2 nullable
- priority default "normal"
- lostReason nullable
- qualifiedAt nullable
- convertedAt nullable
- convertedCustomer nullable relation to Customer
- convertedVehicle nullable relation to Vehicle
- assignedUser nullable relation to User

Source Werte:
- website
- widget
- phone
- email
- whatsapp
- instagram
- facebook
- google_ads
- referral
- manual
- other

Passe LeadCrudController an.

---

## 5. Vehicle Entity erweitern

Datei:
src/Entity/CRM/Vehicle.php

Ergänze:

- generation nullable
- series nullable
- engine nullable
- engineCode nullable
- engineDisplacement nullable
- year nullable
- constructionDate nullable
- firstRegistration nullable
- fuelType nullable
- gearboxType nullable
- driveType nullable
- licensePlate nullable
- mileage integer nullable
- tunedHp integer nullable
- tunedNm integer nullable
- stage nullable
- serviceType nullable
- ecuManufacturer nullable
- ecuType nullable
- ecuSoftwareVersion nullable
- transmissionCode nullable
- emissionStandard nullable
- emissionClass nullable
- apiSource nullable
- apiVehicleId nullable
- apiRawData json nullable
- notes nullable

FuelType Werte:
- petrol
- diesel
- hybrid
- mild_hybrid
- plug_in_hybrid
- electric
- lpg
- cng
- other

GearboxType Werte:
- manual
- automatic
- dsg
- cvt
- zf
- other

DriveType Werte:
- front
- rear
- awd
- fourmatic
- quattro
- xdrive
- other

Stage Werte:
- stage_1
- stage_2
- stage_3
- eco
- vmax
- dsg
- custom

Passe VehicleCrudController an.

---

## 6. Quote Entity erweitern

Datei:
src/Entity/CRM/Quote.php

Ergänze:

- quoteNumber nullable
- lead nullable relation to Lead
- validUntil nullable
- sentAt nullable
- acceptedAt nullable
- rejectedAt nullable
- currency default "EUR"
- discountAmount decimal 10,2 nullable
- discountPercent decimal 5,2 nullable
- introText nullable
- termsText nullable
- footerText nullable
- internalNotes nullable
- customerNotes nullable
- publicToken nullable unique
- publicViewedAt nullable
- createdBy nullable relation to User
- assignedUser nullable relation to User

Passe QuoteCrudController an.

---

## 7. QuoteItem Entity erweitern

Datei:
src/Entity/CRM/QuoteItem.php

Prüfe/ergänze:

- totalTax decimal 10,2
- totalGross decimal 10,2
- serviceType nullable
- stage nullable
- sortOrder integer default 0
- createdAt
- updatedAt

---

## 8. Order Entity erweitern

Datei:
src/Entity/CRM/Order.php

Ergänze:

- orderNumber nullable
- paymentStatus default "open"
- scheduledAt nullable
- startedAt nullable
- completedAt nullable
- cancelledAt nullable
- cancellationReason nullable
- subtotalNet decimal 10,2 nullable
- taxAmount decimal 10,2 nullable
- totalGross decimal 10,2 nullable
- currency default "EUR"
- assignedUser nullable relation to User
- internalNotes nullable
- customerNotes nullable

PaymentStatus Werte:
- open
- deposit_paid
- partially_paid
- paid
- cancelled
- refunded

Passe OrderCrudController an.

---

## 9. Appointment Entity erweitern

Datei:
src/Entity/CRM/Appointment.php

Ergänze Relationen:

- lead nullable
- customer nullable
- vehicle nullable
- order nullable
- assignedUser nullable relation to User

Ergänze Felder:

- type default "consultation"
- title nullable
- description nullable
- location nullable
- startsAt
- endsAt nullable
- durationMinutes integer nullable
- reminderAt nullable
- isReminderSent boolean default false

AppointmentType Werte:
- consultation
- phone_call
- vehicle_dropoff
- tuning_appointment
- test_drive
- follow_up_check
- other

Passe AppointmentCrudController an.

---

## 10. Invoice Entity prüfen und erweitern

Datei:
src/Entity/Billing/Invoice.php

Ergänze, falls noch nicht vorhanden:

- paidAt nullable
- cancelledAt nullable
- tenantCompanySnapshot json nullable
- tenantAddressSnapshot json nullable
- tenantTaxSnapshot json nullable
- tenantBankSnapshot json nullable
- pdfPath nullable

Wichtig:
Beim Erstellen einer Rechnung müssen Snapshots gespeichert werden:

Customer Snapshot:
- Name
- E-Mail
- Adresse

Tenant Snapshot:
- Firma
- Adresse
- Steuerdaten
- Bankdaten

Vehicle Snapshot:
- Fahrzeug
- Leistung
- Stage
- Kennzeichen/VIN optional

---

## 11. InvoiceNumberRange erweitern

Datei:
src/Entity/Billing/InvoiceNumberRange.php

Ergänze:

- resetYearly boolean default true
- formatPattern nullable

Beispiel:
RE-{YEAR}-{NUMBER}

---

## 12. EasyAdmin Forms aufräumen

Passe alle betroffenen CRUD Controller an.

Wichtig:
Nicht alle Felder in Listen anzeigen.

Listenansicht nur mit wichtigsten Feldern.

Detail/Edit in Sections gruppieren.

### TenantCrudController Sections
- Allgemein
- Ansprechpartner
- Adresse
- Steuerdaten
- Rechnung
- Bankdaten
- Branding
- System

### CustomerCrudController Sections
- Allgemein
- Kontakt
- Adresse
- Steuerdaten
- Notizen

### VehicleCrudController Sections
- Fahrzeug
- Motor
- Leistung
- ECU/Getriebe
- API-Daten
- Notizen

### QuoteCrudController Sections
- Allgemein
- Kunde/Fahrzeug
- Beträge
- Texte
- Status
- Public Link

### OrderCrudController Sections
- Allgemein
- Kunde/Fahrzeug
- Status
- Beträge
- Zeitplanung
- Notizen

---

## 13. Migration erstellen

Erstelle Doctrine Migration für alle neuen Felder.

Danach ausführen:

php bin/console doctrine:migrations:migrate

---

## 14. Fixtures aktualisieren

Aktualisiere Fixtures:

- Demo Tenant mit vollständigen Firmendaten
- Demo User mit Name/Telefon
- Demo Customer mit Adresse
- Demo Vehicle mit vollständigen Leistungsdaten
- Demo Quote
- Demo Order
- Demo Invoice, falls Billing Fixtures existieren

Demo Tenant Beispiel:

companyName: TuningFlow Demo Werkstatt GmbH
tradeName: Chip Performance Nord
street: Musterstraße
houseNumber: 12
postalCode: 27568
city: Bremerhaven
country: DE
email: info@example.com
phone: +49 471 123456
taxNumber: 75/123/45678
vatId: DE123456789
defaultCurrency: EUR
defaultLocale: de_DE
timezone: Europe/Berlin
defaultVatRate: 19.00
invoicePrefix: RE
defaultPaymentDueDays: 7

---

## 15. Akzeptanzkriterien

- Tenant enthält vollständige Firmen-, Steuer-, Rechnungs-, Bank- und Brandingdaten.
- User enthält persönliche Profildaten.
- Customer kann Privatkunde, Geschäftskunde, Händler oder Partner sein.
- Lead enthält vollständige Kontakt- und Fahrzeugdaten.
- Vehicle enthält detaillierte Chiptuning-relevante Daten.
- Quote enthält Angebotsnummer, Texte, Public Token und Statusdaten.
- Order enthält Zahlungsstatus, Zeitdaten und Beträge.
- Appointment ist mit Lead/Kunde/Fahrzeug/Auftrag verknüpfbar.
- Invoice speichert Snapshots von Kunde, Tenant und Fahrzeug.
- EasyAdmin zeigt die Felder sauber gruppiert.
- Migration läuft ohne Fehler.
- Fixtures erzeugen realistische Demodaten.

# TASK: TuningFlow Phase 4.4 — CRM Listen, Kalender und Arbeitsansichten verbessern

## Projektstand

TuningFlow CRM ist ein Multi-Tenant CRM für Chiptuning-Händler.

Fertig:
- Phase 1 Projektbasis
- Phase 2 Superadmin
- Phase 3 CRM Core
- Phase 4 Rechnungsmodul

Jetzt sollen die bestehenden CRUD-Ansichten produktiver werden.

## Ziel

Die EasyAdmin-Listen und CRM-Arbeitsansichten sollen fachlich nutzbar werden.

Wichtig:
- IDs in Listen ausblenden
- tenant_id nie anzeigen
- fachliche Nummern vorne anzeigen
- Termine als Kalender und Liste anbieten
- Kundenliste mit Kundennummer vorne
- Angebote mit Angebotsnummer vorne
- Aufträge mit Auftragsnummer vorne
- Rechnungen mit Rechnungsnummer vorne
- Follow-ups als eigene Arbeitsliste
- Dashboard mit Tagesarbeit erweitern

---

## 1. Allgemeine Listenregel

Passe alle TenantAdmin CRUD Controller so an:

In index/list views NICHT anzeigen:
- id
- tenant
- tenant_id
- createdAt als erste Spalte
- updatedAt
- technische externe IDs
- raw JSON Felder
- sync payloads

Stattdessen:
- fachliche Nummer zuerst
- Status
- Kunde
- Fahrzeug
- Datum
- Betrag
- Zuständiger
- Aktionen

Detail/Edit darf mehr Felder zeigen, aber gruppiert in Sections.

---

## 2. Appointment: Kalenderansicht erstellen

Erstelle eine Kalenderansicht für Termine.

Route:
- /app/calendar
oder
- /app/appointments/calendar

Controller:
src/Controller/Admin/TenantAdmin/CalendarController.php

Template:
templates/admin/tenant/calendar/index.html.twig

Funktionen:
- Monatsansicht
- Wochenansicht optional
- Tagesansicht optional
- Termine des aktuellen Tenants laden
- Termine nach startsAt sortieren
- Klick auf Termin führt zur Appointment Detailseite
- Button "Neuer Termin"

Ein Kalender-Event zeigt:
- Uhrzeit
- Kunde
- Fahrzeug
- Terminart
- Status

Beispiel:
10:30 — Max Müller — Audi A6 3.0 TDI — Chiptuning

Wichtig:
- Nur Termine des aktuellen Tenants anzeigen
- Superadmin-Regeln beachten
- Keine Termine anderer Tenants anzeigen

---

## 3. Appointment CRUD Liste verbessern

Passe AppointmentCrudController an.

Index-Spalten in dieser Reihenfolge:
1. startsAt als "Datum"
2. Uhrzeit oder Zeitraum
3. status
4. type als "Terminart"
5. customer
6. vehicle
7. order
8. assignedUser
9. location

Ausblenden:
- id
- tenant
- createdAt
- updatedAt

Standard-Sortierung:
- startsAt ASC

Filter:
- Heute
- Morgen
- Diese Woche
- Überfällig
- Status
- Terminart
- Mitarbeiter

Aktionen:
- Detail
- Bearbeiten
- Als erledigt markieren
- Neuer Termin

---

## 4. Customer Liste verbessern

Passe CustomerCrudController an.

Index-Spalten:
1. customerNumber als "Kundennummer"
2. displayName als "Name/Firma"
3. customerType als "Typ"
4. email
5. phone
6. city
7. country
8. createdAt

Ausblenden:
- id
- tenant
- updatedAt

Standard-Sortierung:
- createdAt DESC

Falls customerNumber fehlt:
- Nummer automatisch beim Erstellen erzeugen
- Format: KD-{YEAR}-{NUMBER}

---

## 5. Lead Liste verbessern

Passe LeadCrudController an.

Index-Spalten:
1. leadNumber als "Leadnummer"
2. status
3. priority
4. displayName als "Name/Firma"
5. source
6. vehicleSummary als "Fahrzeug"
7. requestedStage
8. phone
9. email
10. nextFollowUpAt
11. createdAt

Ausblenden:
- id
- tenant
- convertedCustomer
- convertedVehicle
- updatedAt

Standard-Sortierung:
- createdAt DESC

Falls leadNumber fehlt:
- Nummer automatisch beim Erstellen erzeugen
- Format: LD-{YEAR}-{NUMBER}

Filter:
- Status
- Quelle
- Priorität
- Zuständig
- Follow-up überfällig

---

## 6. Vehicle Liste verbessern

Passe VehicleCrudController an.

Index-Spalten:
1. licensePlate als "Kennzeichen", falls vorhanden
2. vehicleSummary als "Fahrzeug"
3. customer
4. engine
5. stage
6. performanceSummary als "Leistung"
7. year
8. mileage

Ausblenden:
- id
- tenant
- apiRawData
- createdAt
- updatedAt

vehicleSummary Beispiel:
Audi A6 3.0 TDI

performanceSummary Beispiel:
286 PS / 620 Nm → 340 PS / 720 Nm

---

## 7. Quote Liste verbessern

Passe QuoteCrudController an.

Index-Spalten:
1. quoteNumber als "Angebotsnummer"
2. status
3. customer
4. vehicle
5. totalGross als "Brutto"
6. validUntil
7. sentAt
8. createdAt

Ausblenden:
- id
- tenant
- publicToken
- internalNotes
- updatedAt

Standard-Sortierung:
- createdAt DESC

Falls quoteNumber fehlt:
- Nummer automatisch beim Erstellen erzeugen
- Format: AN-{YEAR}-{NUMBER}

Filter:
- Status
- Gültig bis
- Kunde
- Zuständig

Aktionen:
- Detail
- Bearbeiten
- Angebot annehmen
- Auftrag erstellen

---

## 8. Order Liste verbessern

Passe OrderCrudController an.

Index-Spalten:
1. orderNumber als "Auftragsnummer"
2. status
3. paymentStatus als "Zahlung"
4. customer
5. vehicle
6. totalGross als "Brutto"
7. scheduledAt als "Termin"
8. assignedUser

Ausblenden:
- id
- tenant
- quote technische ID
- internalNotes
- updatedAt

Standard-Sortierung:
- scheduledAt ASC, falls vorhanden
- sonst createdAt DESC

Falls orderNumber fehlt:
- Nummer automatisch beim Erstellen erzeugen
- Format: AU-{YEAR}-{NUMBER}

Filter:
- Status
- Zahlungsstatus
- Termin offen
- Zuständig

Aktionen:
- Detail
- Bearbeiten
- Status ändern
- Rechnung erstellen, nur wenn billing aktiv

---

## 9. Invoice Liste verbessern

Passe InvoiceCrudController an.

Index-Spalten:
1. invoiceNumber als "Rechnungsnummer"
2. status
3. paymentStatus als "Zahlung"
4. customer
5. vehicle
6. grossAmount als "Brutto"
7. dueDate
8. provider
9. pdfPath oder PDF-Aktion

Ausblenden:
- id
- tenant
- external IDs
- sync payloads
- updatedAt

Standard-Sortierung:
- invoiceDate DESC

Filter:
- Status
- Zahlungsstatus
- Fällig/überfällig
- Provider

Aktionen:
- Detail
- PDF anzeigen
- Als bezahlt markieren
- Stornieren
- Sync erneut versuchen, wenn externer Provider aktiv ist

---

## 10. Follow-up Arbeitsliste erstellen

Erstelle eine eigene Follow-up Übersicht.

Route:
- /app/follow-ups

Controller:
src/Controller/Admin/TenantAdmin/FollowUpController.php
oder bestehendes FollowUpCrudController erweitern.

Index-Spalten:
1. dueAt als "Fällig"
2. isDone als "Status"
3. priority
4. title
5. entityType/entityLink als "Bezug"
6. customerOrLead als "Kunde/Lead"
7. assignedUser

Filter:
- Heute
- Überfällig
- Diese Woche
- Offen
- Erledigt
- Zuständig

Aktionen:
- Als erledigt markieren
- Verschieben
- Datensatz öffnen

---

## 11. Dashboard erweitern

Passe TenantAdmin Dashboard /app an.

Neue Bereiche:

### Heute
- Termine heute
- Follow-ups heute
- Aufträge heute
- Überfällige Follow-ups

### Pipeline
- Neue Leads
- Offene Angebote
- Angenommene Angebote ohne Auftrag
- Offene Rechnungen

### Schnellzugriffe
- Kalender öffnen
- Alle Termine
- Follow-ups
- Offene Angebote
- Offene Aufträge
- Offene Rechnungen

---

## 12. Fachliche Nummern statt IDs

Implementiere fachliche Nummern, falls noch nicht vorhanden.

Formate:
- Customer: KD-{YEAR}-{NUMBER}
- Lead: LD-{YEAR}-{NUMBER}
- Quote: AN-{YEAR}-{NUMBER}
- Order: AU-{YEAR}-{NUMBER}
- Invoice: RE-{YEAR}-{NUMBER}

Technische IDs dürfen nicht in Listen erscheinen.

Empfohlen:
Erstelle NumberRangeService oder einzelne Services:
- CustomerNumberService
- LeadNumberService
- QuoteNumberService
- OrderNumberService
- InvoiceNumberService

Wichtig:
- Nummern tenantbezogen erzeugen
- Jahreswechsel berücksichtigen
- Keine doppelten Nummern pro Tenant
- Existing records ohne Nummer per Command nachnummerieren

Optionaler Command:
php bin/console tuningflow:numbers:backfill

---

## 13. Display Helper ergänzen

Ergänze Methoden in Entities oder Services:

Customer:
- getDisplayName()

Lead:
- getDisplayName()
- getVehicleSummary()

Vehicle:
- getVehicleSummary()
- getPerformanceSummary()

Quote:
- getDisplayTitle()

Order:
- getDisplayTitle()

Invoice:
- getDisplayTitle()

Diese Methoden sollen in EasyAdmin-Listen verwendet werden.

---

## 14. Akzeptanzkriterien

- Termine haben eine Kalenderansicht.
- Termine haben eine saubere Listenansicht mit Datum vorne.
- IDs sind in allen Listen ausgeblendet.
- tenant_id wird nirgendwo angezeigt.
- Kundenliste beginnt mit Kundennummer.
- Leadliste beginnt mit Leadnummer.
- Angebotsliste beginnt mit Angebotsnummer.
- Auftragsliste beginnt mit Auftragsnummer.
- Rechnungsliste beginnt mit Rechnungsnummer.
- Fahrzeuge zeigen kompakte Fahrzeug- und Leistungszusammenfassung.
- Follow-ups sind als Arbeitsliste nutzbar.
- Dashboard zeigt Tagesarbeit und Pipeline.
- Alle Listen sind tenant-sicher.
- Nummern werden automatisch erzeugt.
> [!WARNING]
> Archivdokument: Dieser Stand ist historisch und kann veraltet sein.  
> Aktuelle Referenzdokumente (Stand 2026-05-01): `STATUS.md`, `TASKS_NEW.md`, `feature.md`, `docs/operations/lexoffice-polling.md`.


tuningflow.intelligent-automotive.de/public

sollte die Symfony-App nicht komplett in /public liegen, sondern so:

/home/intelligent/htdocs/tuningflow.intelligent-automotive.de/
├── bin/
├── config/
├── migrations/
├── public/
├── src/
├── templates/
├── translations/
├── var/
├── vendor/
├── composer.json
├── composer.lock
├── .env
└── .env.local

public/ ist nur der Webroot.

⸻

Zielstruktur: TuningFlow CRM SaaS

/home/intelligent/htdocs/tuningflow.intelligent-automotive.de/
├── bin/
│   └── console
│
├── config/
│   ├── packages/
│   ├── routes/
│   ├── services.yaml
│   └── bundles.php
│
├── migrations/
│
├── public/
│   ├── index.php
│   ├── build/
│   ├── assets/
│   └── uploads/
│
├── src/
│   ├── Controller/
│   │   ├── Admin/
│   │   │   ├── SuperAdmin/
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── TenantCrudController.php
│   │   │   │   ├── ModuleCrudController.php
│   │   │   │   ├── SubscriptionPlanCrudController.php
│   │   │   │   ├── UserCrudController.php
│   │   │   │   └── SystemLogCrudController.php
│   │   │   │
│   │   │   └── TenantAdmin/
│   │   │       ├── DashboardController.php
│   │   │       ├── LeadCrudController.php
│   │   │       ├── CustomerCrudController.php
│   │   │       ├── VehicleCrudController.php
│   │   │       ├── QuoteCrudController.php
│   │   │       ├── OrderCrudController.php
│   │   │       ├── AppointmentCrudController.php
│   │   │       └── InvoiceCrudController.php
│   │   │
│   │   ├── Api/
│   │   │   ├── AuthController.php
│   │   │   ├── LeadApiController.php
│   │   │   ├── CustomerApiController.php
│   │   │   ├── VehicleApiController.php
│   │   │   ├── QuoteApiController.php
│   │   │   ├── OrderApiController.php
│   │   │   ├── InvoiceApiController.php
│   │   │   └── WidgetLeadController.php
│   │   │
│   │   └── Frontend/
│   │       ├── LandingController.php
│   │       ├── PublicQuoteController.php
│   │       └── WidgetController.php
│   │
│   ├── Entity/
│   │   ├── Core/
│   │   │   ├── Tenant.php
│   │   │   ├── User.php
│   │   │   ├── Role.php
│   │   │   ├── Permission.php
│   │   │   ├── SubscriptionPlan.php
│   │   │   ├── TenantSubscription.php
│   │   │   ├── Module.php
│   │   │   ├── TenantModule.php
│   │   │   └── ActivityLog.php
│   │   │
│   │   ├── CRM/
│   │   │   ├── Lead.php
│   │   │   ├── Customer.php
│   │   │   ├── Vehicle.php
│   │   │   ├── Quote.php
│   │   │   ├── QuoteItem.php
│   │   │   ├── Order.php
│   │   │   ├── Appointment.php
│   │   │   ├── Note.php
│   │   │   ├── FollowUp.php
│   │   │   └── CommunicationLog.php
│   │   │
│   │   ├── Billing/
│   │   │   ├── Invoice.php
│   │   │   ├── InvoiceItem.php
│   │   │   ├── InvoiceNumberRange.php
│   │   │   ├── InvoiceIntegration.php
│   │   │   ├── InvoiceExternalReference.php
│   │   │   └── InvoiceSyncLog.php
│   │   │
│   │   ├── VehicleData/
│   │   │   ├── ApiVehicleReference.php
│   │   │   ├── VehicleApiCache.php
│   │   │   ├── StageSelection.php
│   │   │   └── ServiceType.php
│   │   │
│   │   └── Widget/
│   │       ├── WidgetConfig.php
│   │       └── WidgetSubmission.php
│   │
│   ├── Enum/
│   │   ├── LeadStatus.php
│   │   ├── QuoteStatus.php
│   │   ├── OrderStatus.php
│   │   ├── AppointmentStatus.php
│   │   ├── InvoiceStatus.php
│   │   ├── PaymentStatus.php
│   │   ├── ModuleKey.php
│   │   └── InvoiceProvider.php
│   │
│   ├── Repository/
│   │   ├── TenantRepository.php
│   │   ├── LeadRepository.php
│   │   ├── CustomerRepository.php
│   │   ├── VehicleRepository.php
│   │   ├── QuoteRepository.php
│   │   ├── OrderRepository.php
│   │   └── InvoiceRepository.php
│   │
│   ├── Security/
│   │   ├── TenantResolver.php
│   │   ├── TenantVoter.php
│   │   ├── ModuleVoter.php
│   │   ├── LoginAuthenticator.php
│   │   └── AccessDeniedHandler.php
│   │
│   ├── Service/
│   │   ├── Tenant/
│   │   │   ├── TenantContext.php
│   │   │   ├── TenantModuleChecker.php
│   │   │   └── TenantSettingsService.php
│   │   │
│   │   ├── CRM/
│   │   │   ├── LeadService.php
│   │   │   ├── CustomerService.php
│   │   │   ├── VehicleService.php
│   │   │   ├── QuoteService.php
│   │   │   ├── OrderService.php
│   │   │   └── FollowUpService.php
│   │   │
│   │   ├── Billing/
│   │   │   ├── InvoiceService.php
│   │   │   ├── InvoiceNumberService.php
│   │   │   ├── InvoicePdfService.php
│   │   │   ├── InvoiceProviderResolver.php
│   │   │   └── Integration/
│   │   │       ├── LexofficeInvoiceProvider.php
│   │   │       ├── InternalInvoiceProvider.php
│   │   │       └── SevDeskInvoiceProvider.php
│   │   │
│   │   ├── VehicleData/
│   │   │   ├── VehicleApiClient.php
│   │   │   ├── VehicleDataService.php
│   │   │   ├── StageDataService.php
│   │   │   └── VehicleApiCacheService.php
│   │   │
│   │   └── Widget/
│   │       ├── WidgetConfigService.php
│   │       └── WidgetLeadService.php
│   │
│   ├── EventSubscriber/
│   │   ├── TenantSubscriber.php
│   │   ├── ActivityLogSubscriber.php
│   │   └── ModuleAccessSubscriber.php
│   │
│   ├── Form/
│   │   ├── CRM/
│   │   ├── Billing/
│   │   └── Settings/
│   │
│   └── DataFixtures/
│       ├── AppFixtures.php
│       ├── ModuleFixtures.php
│       ├── SubscriptionPlanFixtures.php
│       └── DemoTenantFixtures.php
│
├── templates/
│   ├── base.html.twig
│   │
│   ├── admin/
│   │   ├── superadmin/
│   │   │   ├── dashboard.html.twig
│   │   │   ├── tenants/
│   │   │   ├── modules/
│   │   │   └── system/
│   │   │
│   │   └── tenant/
│   │       ├── dashboard.html.twig
│   │       ├── leads/
│   │       ├── customers/
│   │       ├── vehicles/
│   │       ├── quotes/
│   │       ├── orders/
│   │       ├── appointments/
│   │       └── invoices/
│   │
│   ├── frontend/
│   │   ├── landing.html.twig
│   │   ├── quote_public.html.twig
│   │   └── widget_embed.html.twig
│   │
│   ├── emails/
│   │   ├── quote_sent.html.twig
│   │   ├── appointment_confirmed.html.twig
│   │   └── invoice_created.html.twig
│   │
│   └── pdf/
│       └── invoice.html.twig
│
├── assets/
│   ├── app.js
│   ├── styles/
│   │   ├── app.css
│   │   ├── admin.css
│   │   └── tenant-dashboard.css
│   │
│   └── widget/
│       ├── widget.js
│       └── widget.css
│
├── var/
│   ├── cache/
│   ├── log/
│   └── uploads/
│
├── vendor/
├── composer.json
├── package.json
├── importmap.php
├── symfony.lock
├── .env
├── .env.local
└── README.md

⸻

Wichtige Bereiche

1. Superadmin

Pfad intern:

src/Controller/Admin/SuperAdmin/
templates/admin/superadmin/

Route zum Beispiel:

/superadmin

Aufgabe:

Mandanten, Module, Pakete, Nutzer, Logs und Systemverwaltung

⸻

2. Händler-CRM

Pfad intern:

src/Controller/Admin/TenantAdmin/
templates/admin/tenant/

Route zum Beispiel:

/app

oder:

/dashboard

Aufgabe:

Leads, Kunden, Fahrzeuge, Angebote, Aufträge, Termine, Rechnungen

⸻

3. API

Pfad:

src/Controller/Api/

Route:

/api/*

Beispiele:

/api/leads
/api/customers
/api/vehicles
/api/quotes
/api/orders
/api/invoices
/api/widget/lead

⸻

4. Öffentliche Seiten

Pfad:

src/Controller/Frontend/
templates/frontend/

Routen:

/
 /angebot/{token}
 /widget/{tenantSlug}

⸻

Module im System

Die Module sollten als Feature-Flags pro Tenant laufen.

Module Keys

crm_core
billing
vehicle_api
website_widget
payments
communication
file_upload
analytics
partner_portal

⸻

Empfohlene Datenbankstruktur

Core

tenants
users
roles
permissions
subscription_plans
tenant_subscriptions
modules
tenant_modules
activity_logs

CRM

leads
customers
vehicles
quotes
quote_items
orders
appointments
notes
follow_ups
communication_logs

Rechnungen

invoices
invoice_items
invoice_number_ranges
invoice_integrations
invoice_external_references
invoice_sync_logs

Fahrzeugdaten-API

api_vehicle_references
vehicle_api_cache
stage_selections
service_types

Website Widget

widget_configs
widget_submissions

⸻

Erste Routenstruktur

# config/routes.yaml
controllers:
    resource:
        path: ../src/Controller/
        namespace: App\Controller
    type: attribute

Dann in den Controllern per Attribute:

#[Route('/superadmin', name: 'superadmin_')]
#[Route('/app', name: 'tenant_admin_')]
#[Route('/api', name: 'api_')]
#[Route('/', name: 'frontend_')]

⸻

Apache/Nginx Webroot

Dein Webserver muss auf diesen Ordner zeigen:

/home/intelligent/htdocs/tuningflow.intelligent-automotive.de/public

Nicht auf:

/home/intelligent/htdocs/tuningflow.intelligent-automotive.de

⸻

Nginx Beispiel

server {
    listen 80;
    server_name tuningflow.intelligent-automotive.de;
    root /home/intelligent/htdocs/tuningflow.intelligent-automotive.de/public;
    index index.php index.html;
    access_log /var/log/nginx/tuningflow_access.log;
    error_log /var/log/nginx/tuningflow_error.log;
    location / {
        try_files $uri /index.php$is_args$args;
    }
    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_split_path_info ^(.+\.php)(/.*)$;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        internal;
    }
    location ~ \.php$ {
        return 404;
    }
}

Falls du PHP 8.4 nutzt, dann entsprechend:

/run/php/php8.4-fpm.sock

⸻

Startbefehle für den Server

Im Projektordner:

cd /home/intelligent/htdocs/tuningflow.intelligent-automotive.de

Symfony installieren, falls neu:

composer create-project symfony/skeleton .

Pakete:

composer require webapp
composer require easycorp/easyadmin-bundle
composer require doctrine orm
composer require doctrine/doctrine-migrations-bundle
composer require symfony/security-bundle
composer require symfony/uid
composer require symfony/mailer
composer require knplabs/knp-snappy-bundle

Für Assets:

composer require symfony/asset-mapper

Oder mit Vite/Encore später separat.

⸻

Erste Ordner direkt anlegen

mkdir -p src/Controller/Admin/SuperAdmin
mkdir -p src/Controller/Admin/TenantAdmin
mkdir -p src/Controller/Api
mkdir -p src/Controller/Frontend
mkdir -p src/Entity/Core
mkdir -p src/Entity/CRM
mkdir -p src/Entity/Billing
mkdir -p src/Entity/VehicleData
mkdir -p src/Entity/Widget
mkdir -p src/Enum
mkdir -p src/Security
mkdir -p src/Service/Tenant
mkdir -p src/Service/CRM
mkdir -p src/Service/Billing/Integration
mkdir -p src/Service/VehicleData
mkdir -p src/Service/Widget
mkdir -p src/EventSubscriber
mkdir -p src/DataFixtures
mkdir -p templates/admin/superadmin
mkdir -p templates/admin/tenant
mkdir -p templates/frontend
mkdir -p templates/emails
mkdir -p templates/pdf
mkdir -p assets/styles
mkdir -p assets/widget
mkdir -p var/uploads

⸻

.env.local Beispiel

APP_ENV=prod
APP_SECRET=change_this_secret
DATABASE_URL="mysql://DB_USER:DB_PASSWORD@127.0.0.1:3306/tuningflow?serverVersion=8.0&charset=utf8mb4"
MAILER_DSN=null://null
APP_BASE_URL=https://tuningflow.intelligent-automotive.de
VEHICLE_API_BASE_URL=https://verwaltung.tuningfux.de
VEHICLE_API_TOKEN=
VEHICLE_API_TOKEN_ID=
INVOICE_ENCRYPTION_KEY=change_this_long_random_key

⸻

Wichtig: Mandantenfähigkeit

Jede CRM-Tabelle braucht später tenant_id.

Also:

Lead -> tenant
Customer -> tenant
Vehicle -> tenant
Quote -> tenant
Order -> tenant
Invoice -> tenant
Appointment -> tenant
Note -> tenant

Der Superadmin darf alle sehen.
Der Händler sieht nur seine eigenen Daten.

⸻

Sinnvolle Reihenfolge zum Bauen

Phase 1: Projektbasis

Symfony installieren
EasyAdmin installieren
Login bauen
User Entity bauen
Tenant Entity bauen
Rollen vorbereiten

Phase 2: Superadmin

Superadmin Dashboard
Tenant CRUD
User CRUD
Module CRUD
SubscriptionPlan CRUD
TenantModule Verwaltung

Phase 3: CRM Core

Lead Entity
Customer Entity
Vehicle Entity
Quote Entity
Order Entity
Appointment Entity
Note Entity
FollowUp Entity
Tenant-Dashboard

Phase 4: Rechnungsmodul

Invoice Entity
InvoiceItem Entity
InvoiceNumberRange
PDF Rechnung
InvoiceProvider Struktur
Lexoffice als optionale Integration vorbereiten

Phase 5: Fahrzeugdaten-API

VehicleApiClient
VehicleApiCache
StageSelection
Datenübernahme in Lead/Fahrzeug/Angebot

Phase 6: Website Widget

WidgetConfig
Public Widget Route
Lead Submission
Tenant Branding

⸻

Kurzer Codex-Prompt für die Struktur

# TASK: TuningFlow CRM SaaS Projektstruktur erstellen
Projektroot:
`/home/intelligent/htdocs/tuningflow.intelligent-automotive.de`
Webroot:
`/home/intelligent/htdocs/tuningflow.intelligent-automotive.de/public`
Erstelle eine Symfony SaaS-Struktur für ein Multi-Tenant CRM für Chiptuning-Händler.
## Hauptbereiche
1. Superadmin
Pfad:
`src/Controller/Admin/SuperAdmin`
Templates:
`templates/admin/superadmin`
Route:
`/superadmin`
Funktionen:
- Tenants
- Users
- Modules
- Subscription Plans
- System Logs
2. Händler CRM
Pfad:
`src/Controller/Admin/TenantAdmin`
Templates:
`templates/admin/tenant`
Route:
`/app`
Funktionen:
- Leads
- Customers
- Vehicles
- Quotes
- Orders
- Appointments
- Invoices
- Follow-ups
- Notes
3. API
Pfad:
`src/Controller/Api`
Route:
`/api`
4. Frontend/Public
Pfad:
`src/Controller/Frontend`
Routes:
- `/`
- `/angebot/{token}`
- `/widget/{tenantSlug}`
## Entity Namespaces
Erstelle Ordner:
- `src/Entity/Core`
- `src/Entity/CRM`
- `src/Entity/Billing`
- `src/Entity/VehicleData`
- `src/Entity/Widget`
## Core Entities
- Tenant
- User
- Role
- Permission
- SubscriptionPlan
- TenantSubscription
- Module
- TenantModule
- ActivityLog
## CRM Entities
- Lead
- Customer
- Vehicle
- Quote
- QuoteItem
- Order
- Appointment
- Note
- FollowUp
- CommunicationLog
## Billing Entities
- Invoice
- InvoiceItem
- InvoiceNumberRange
- InvoiceIntegration
- InvoiceExternalReference
- InvoiceSyncLog
Wichtig:
Lexoffice ist keine eigene Hauptfunktion, sondern nur eine optionale Integration innerhalb des Rechnungsmoduls.
## VehicleData Entities
- ApiVehicleReference
- VehicleApiCache
- StageSelection
- ServiceType
## Widget Entities
- WidgetConfig
- WidgetSubmission
## Services
Erstelle Ordner:
- `src/Service/Tenant`
- `src/Service/CRM`
- `src/Service/Billing`
- `src/Service/Billing/Integration`
- `src/Service/VehicleData`
- `src/Service/Widget`
## Security
Erstelle:
- TenantResolver
- TenantContext
- TenantVoter
- ModuleVoter
- ModuleAccessSubscriber
## Wichtig
- Jede CRM-Entity muss tenantfähig vorbereitet werden.
- Module müssen pro Tenant aktivierbar/deaktivierbar sein.
- Superadmin sieht alles.
- Tenant-User sehen nur eigene Daten.
- CRM Core ist Pflicht.
- Rechnungen, API-Fahrzeugdaten, Website Widget, Zahlungen, Kommunikation und File Upload sind optionale Module.
- File Upload ist NICHT Bestandteil des MVP.

Damit hast du eine saubere Basis für:

TuningFlow — das CRM für Chiptuning-Händler.
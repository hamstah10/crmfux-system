# API: Website-Lead Anbindung

Dokumentation für die Anbindung der TuningFlow-Website (`crmfux.intelligent-automotive.de`) an das CRM.

---

## Endpoint

```
POST https://tuningflow.intelligent-automotive.de/api/leads/submit
Content-Type: application/json
```

---

## Pflichtfelder

| Feld | Typ | Beschreibung |
|---|---|---|
| `name` | string | Vor- und Nachname des Nutzers |
| `firma` | string | Firmenname / Werkstattname |
| `email` | string | E-Mail-Adresse |
| `sourceModule` | string | Woher kommt die Anfrage (Enum, siehe unten) |
| `privacyAccepted` | boolean | Datenschutz-Checkbox — muss `true` sein |

## Optionale Felder

| Feld | Typ | Beschreibung |
|---|---|---|
| `telefon` | string | Telefonnummer |
| `sourceUrl` | string | URL der Seite, von der abgesendet wird |
| `sourceComponent` | string | Name der Formular-Komponente |
| `message` | string | Freitext-Nachricht des Nutzers |
| `payload` | object | Modul-spezifische Daten (siehe unten) |
| `utmSource` | string | UTM-Parameter aus der URL |
| `utmMedium` | string | |
| `utmCampaign` | string | |
| `utmTerm` | string | |
| `utmContent` | string | |
| `website` | string | **Honeypot** — Feld muss leer bleiben |
| `_formTime` | number | Unix-Timestamp beim Form-Load (Spam-Schutz) |

---

## `sourceModule` Werte

| Wert | Seite / Komponente |
|---|---|
| `chiptuning` | Startseite — Chiptuning-Konfigurator |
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
| `unknown` | Fallback |

---

## `payload` Struktur

Das `payload`-Objekt nimmt modul-spezifische Felder auf. Alle Felder sind optional.

### Chiptuning-Konfigurator

```json
{
  "module": "chiptuning",
  "formType": "chiptuning_configurator",
  "vehicle": {
    "brand": "Audi",
    "model": "A6 3.0 TDI",
    "stage": "Stage 1",
    "stockHp": 286,
    "stockNm": 620,
    "tunedHp": 340,
    "tunedNm": 720
  }
}
```

### Modul-Detailseiten (Fahrzeugdaten-API, Widget, Rechnungen usw.)

```json
{
  "module": "website_widget",
  "formType": "module_detail",
  "fields": {
    "websiteUrl": "https://example.de",
    "platform": "WordPress",
    "brandColor": "#b4e600",
    "mainGoal": "mehr Anfragen"
  }
}
```

### Pricing

```json
{
  "module": "pricing",
  "formType": "pricing_cta",
  "pricing": {
    "selectedPackage": "Business"
  }
}
```

### Demo-Anfrage

```json
{
  "module": "demo_general",
  "formType": "demo_request",
  "fields": {
    "message": "Ich möchte eine Demo sehen."
  }
}
```

---

## Responses

### 201 — Erfolg

```json
{
  "success": true,
  "leadId": "550e8400-e29b-41d4-a716-446655440000",
  "message": "Deine Anfrage wurde erfolgreich gesendet."
}
```

### 422 — Validierungsfehler

```json
{
  "success": false,
  "message": "Bitte gib eine gültige E-Mail-Adresse ein."
}
```

Mögliche Fehlermeldungen:

- `Bitte gib deinen Namen an.`
- `Bitte gib deinen Firmennamen an.`
- `Bitte gib deine E-Mail-Adresse an.`
- `Bitte gib eine gültige E-Mail-Adresse ein.`
- `Bitte stimme den Datenschutzbestimmungen zu.`

### 429 — Rate Limit / Spam-Schutz

```json
{
  "success": false,
  "message": "Zu viele Anfragen. Bitte versuche es später erneut."
}
```

### 500 — Serverfehler

```json
{
  "success": false,
  "message": "Die Anfrage konnte nicht gesendet werden. Bitte versuche es erneut."
}
```

---

## Spam-Schutz

Drei Ebenen sind aktiv:

**1. Honeypot**
Feld `website` muss leer bleiben. Bots füllen es automatisch — die Submission wird dann still verworfen (Response `200` ohne DB-Eintrag).

**2. Mindest-Absendezeit**
`_formTime` muss beim Laden des Formulars auf `Math.floor(Date.now() / 1000)` gesetzt werden. Wird das Formular in unter 3 Sekunden abgesendet, antwortet der Server mit `429`.

**3. Rate Limit**
Maximal 10 Submissions pro IP-Adresse pro Stunde.

---

## CORS

Erlaubte Origins:

- `https://crmfux.intelligent-automotive.de`
- `http://localhost:5173`
- `http://localhost:3000`

Weitere Origins in `src/Controller/Api/WebsiteLeadController.php` → `ALLOWED_ORIGINS` eintragen.

---

## Vollständiges Beispiel (JavaScript)

```js
async function submitLead({ name, firma, email, telefon, sourceModule, payload }) {
  const formLoadTime = Math.floor(Date.now() / 1000) - 5;

  // UTM aus URL lesen
  const params = new URLSearchParams(window.location.search);

  const body = {
    name,
    firma,
    email,
    telefon: telefon ?? '',
    sourceModule,
    sourceUrl: window.location.pathname,
    privacyAccepted: true,
    payload,
    website: '',           // Honeypot — leer lassen
    _formTime: formLoadTime,
    utmSource:   params.get('utm_source')   ?? undefined,
    utmMedium:   params.get('utm_medium')   ?? undefined,
    utmCampaign: params.get('utm_campaign') ?? undefined,
    utmTerm:     params.get('utm_term')     ?? undefined,
    utmContent:  params.get('utm_content')  ?? undefined,
  };

  const res = await fetch(
    'https://tuningflow.intelligent-automotive.de/api/leads/submit',
    {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body),
    }
  );

  return await res.json(); // { success, leadId?, message }
}
```

---

## CRM-Ablage

Leads landen im SuperAdmin unter:

```
https://tuningflow.intelligent-automotive.de/superadmin/website-lead
```

Jeder Lead enthält: Kontaktdaten, Quell-Modul, Payload-Zusammenfassung, UTM-Tracking, IP-Adresse, Datenschutz-Zeitstempel.

---

## Verwandte Betriebsdokumente (Update 2026-05-01)

- Lexoffice Polling Betrieb: `docs/operations/lexoffice-polling.md`
- Website-Pakete/Module API:
  - `GET /api/website/packages`
  - `GET /api/website/modules`

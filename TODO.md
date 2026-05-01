# TODO – SuperAdmin Pakete/Module als Website-API ausliefern

- [x] Öffentlichen API-Controller für Website-Daten anlegen (`src/Controller/Api/WebsitePackagesApiController.php`)
- [x] Endpoint `GET /api/website/packages` implementieren
  - [x] nur aktive + öffentliche Pakete laden
  - [x] Paketdaten (key, name, beschreibung, preis, badge, popular, sortierung) serialisieren
  - [x] enthaltene Module je Paket auflösen und mitsenden
- [x] Endpoint `GET /api/website/modules` implementieren
  - [x] nur aktive + öffentliche + buchbare Module laden
  - [x] Moduldaten (key, name, beschreibung, preis, flags, icon/color, sortierung) serialisieren
- [x] Kurzer Syntax-/Route-Check via Konsole ausführen

## Update 2026-05-01
- Konsolencheck durchgeführt (`lint:yaml`, `debug:router`) und erfolgreich.
- Basis-Smoke-Tests ergänzt und grün.

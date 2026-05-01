# Lexoffice Polling Betrieb

## Zweck
Der Polling-Job synchronisiert externe Lexoffice-Rechnungszustände zurück ins CRM.

Ausgeführt wird:
- `tuningflow:billing:poll-lexoffice-status`
- Optional für einzelne Rechnung: `tuningflow:billing:poll-lexoffice-status <invoice-uuid>`

## Empfohlene Frequenz
- Standard: **alle 15 Minuten**
- Hohes Volumen: alle 5 Minuten
- Niedriges Volumen: alle 30 Minuten

## Cron (Empfehlung)
Crontab-Eintrag (alle 15 Minuten):

```cron
*/15 * * * * /home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/bin/cron-lexoffice-poll.sh >> /var/log/tuningflow-lexoffice-poll.log 2>&1
```

## systemd Timer (Alternative)
Service-Datei (`/etc/systemd/system/tuningflow-lexoffice-poll.service`):

```ini
[Unit]
Description=TuningFlow Lexoffice Polling

[Service]
Type=oneshot
User=www-data
WorkingDirectory=/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de
ExecStart=/usr/bin/php bin/console tuningflow:billing:poll-lexoffice-status --env=prod
```

Timer-Datei (`/etc/systemd/system/tuningflow-lexoffice-poll.timer`):

```ini
[Unit]
Description=Run TuningFlow Lexoffice Polling every 15 minutes

[Timer]
OnCalendar=*:0/15
Persistent=true

[Install]
WantedBy=timers.target
```

Aktivieren:

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now tuningflow-lexoffice-poll.timer
sudo systemctl status tuningflow-lexoffice-poll.timer
```

## Health-Check Command

Für schnelle Fehlerdiagnose:

```bash
php bin/console tuningflow:billing:health-lexoffice-sync
php bin/console tuningflow:billing:health-lexoffice-sync 50
```

Zeigt die letzten fehlgeschlagenen Lexoffice-Syncs (Zeit, Rechnung, Action, Fehler).

# TuningFlow CRM

Kurzüberblick und tägliche Betriebsbefehle für das Projekt.

## Schnellstart

```bash
composer install
php bin/console doctrine:migrations:migrate -n
php -S 127.0.0.1:8000 -t public
```

## Wichtige Befehle

### Qualität

```bash
php bin/console lint:yaml config --parse-tags
php bin/phpunit --testdox
```

### Lexoffice Sync

```bash
# Einzelne Rechnung synchronisieren
php bin/console tuningflow:billing:sync-lexoffice <invoice-uuid>

# Status-Rücksync (alle)
php bin/console tuningflow:billing:poll-lexoffice-status

# Status-Rücksync (eine Rechnung)
php bin/console tuningflow:billing:poll-lexoffice-status <invoice-uuid>

# Health-Check: letzte fehlgeschlagene Syncs
php bin/console tuningflow:billing:health-lexoffice-sync
php bin/console tuningflow:billing:health-lexoffice-sync 50
```

### Betrieb (Cron)

```bash
bin/cron-lexoffice-poll.sh
```

## Markdown-Dokumentation

### Root

- [README.md](/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/README.md)
- [STATUS.md](/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/STATUS.md)
- [TASKS_NEW.md](/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/TASKS_NEW.md)
- [TODO.md](/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/TODO.md)
- [feature.md](/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/feature.md)
- [API_LEADS.md](/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/API_LEADS.md)

### Betrieb

- [docs/operations/lexoffice-polling.md](/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/docs/operations/lexoffice-polling.md)

### Öffentliche/Legacy-Doku

- [public/docs/STATUS.md](/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/public/docs/STATUS.md)
- [public/docs/TASKS.md](/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/public/docs/TASKS.md)
- [public/docs/TASKS_4.5.md](/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/public/docs/TASKS_4.5.md)
- [public/docs/TASKS_MODULE.md](/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/public/docs/TASKS_MODULE.md)
- [public/docs/TASKS_NEW.md](/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/public/docs/TASKS_NEW.md)

### Frontend-Teilprojekt

- [templates/frontend/fux-kern-verbindung/README.md](/home/tuningflow/htdocs/tuningflow.intelligent-automotive.de/templates/frontend/fux-kern-verbindung/README.md)

# AGENTS – Componist Backup (CLI)

## Zweck

CLI/Scheduler-Backup: MySQL per PDO dumpen, als ZIP unter `storage/backups` speichern, alte Dateien rotieren, optional E-Mail senden.

## Grenzen & Abhängigkeiten

- Gehört rein: `componist:db-backup`, Queue-Job, Scheduler, Notifications
- Gehört nicht: Dashboard-Backup (`reinholdjesse/backup`)
- Kein Admin-Gate — läuft per CLI/Cron, nicht per HTTP

## Struktur

```
src/Domain/BackupFilenameRules.php
src/Application/{DatabaseBackupCredentials,DatabaseBackupService}.php
src/Infrastructure/{PdoMysqlDumpService,BackupPathGuard,BackupIdentifierGuard}.php
src/Commands/DatabaseBackupCommand.php
src/Jobs/CreateDatabaseDumpJob.php
```

## Einbindung

- Provider: `Componist\Backup\BackupServiceProvider`
- Config: `componist_backup` (Publish-Tag: `componist.backup`)
- Command: `componist:db-backup` (`--sync` für direkte Ausführung)

## Konventionen

- Scheduler nutzt `--sync`, damit kein Queue-Worker nötig ist
- Fehlertexte in Notifications auf Deutsch

## Tests

```bash
php artisan test --compact --testsuite="Componist Backup CLI"
```

Guards (Unit), Command/Job/Service (Feature, Dump mockbar).

## Security

- PDO + `BackupIdentifierGuard` — kein Raw-SQL mit User-Input
- `BackupPathGuard` — Path-Jail, nur `backup_*.zip` / `backup_*.sql`
- Kein `env()` außerhalb Config (Notification nutzt `config('app.name')`)
- Skill `security-audit` bei Dump-/Pfad-Änderungen

## Do / Don’t

- Do: Dump-Service in Tests mocken; Rotation über `listBackupZipFiles()`
- Don’t: Shell-Dumps; Dateinamen aus User-Input; Config-Merge im Provider auskommentieren lassen

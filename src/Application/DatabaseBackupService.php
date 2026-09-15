<?php

declare(strict_types=1);

namespace Componist\Backup\Application;

use Componist\Backup\Infrastructure\PdoMysqlDumpService;
use Componist\Backup\Notifications\BackupStatusNotification;
use Componist\Backup\Infrastructure\BackupPathGuard;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use ZipArchive;

class DatabaseBackupService
{
    public function __construct(
        private readonly PdoMysqlDumpService $dumpService,
        private readonly BackupPathGuard $pathGuard,
    ) {}

    public function run(): bool
    {
        $credentials = DatabaseBackupCredentials::fromConfig();
        $recipient = (string) config('componist_backup.notify_email', '');

        if (! $credentials->isComplete()) {
            $this->notifyFailure($recipient, 'Datenbank-Zugangsdaten sind unvollständig.');

            return false;
        }

        $timestamp = now()->format('Y-m-d_H-i-s');

        try {
            $paths = $this->pathGuard->backupPathsForTimestamp($timestamp);
            $this->dumpService->dumpToFile($credentials, $paths['sql']);

            if (! $this->createZip($paths['sql'], $paths['zip'])) {
                throw new RuntimeException('ZIP konnte nicht erstellt werden.');
            }

            if (is_file($paths['sql'])) {
                unlink($paths['sql']);
            }

            $this->pruneOldBackups();

            if ($this->shouldNotifySuccess()) {
                $this->notifySuccess($recipient, $paths['zip']);
            }

            return true;
        } catch (\Throwable $e) {
            $this->notifyFailure($recipient, $e->getMessage());

            return false;
        }
    }

    public function pruneOldBackups(): void
    {
        $maxBackups = max(1, (int) config('componist_backup.max_backups', 7));
        $files = $this->pathGuard->listBackupZipFiles();

        foreach (array_slice($files, $maxBackups) as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    private function createZip(string $sqlPath, string $zipPath): bool
    {
        if (! is_file($sqlPath)) {
            return false;
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }

        $zip->addFile($sqlPath, basename($sqlPath));
        $zip->close();

        return is_file($zipPath);
    }

    private function shouldNotifySuccess(): bool
    {
        $recipient = (string) config('componist_backup.notify_email', '');

        return $recipient !== ''
            && filter_var($recipient, FILTER_VALIDATE_EMAIL)
            && (bool) config('componist_backup.settings.send_mail_by_success', true);
    }

    private function notifySuccess(string $recipient, string $zipPath): void
    {
        if ($recipient === '' || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        Notification::route('mail', $recipient)->notify(new BackupStatusNotification(
            'success',
            'Das PDO-Datenbank-Backup wurde erfolgreich erstellt: '.$zipPath
        ));
    }

    private function notifyFailure(string $recipient, string $message): void
    {
        if ($recipient === '' || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        Notification::route('mail', $recipient)->notify(new BackupStatusNotification(
            'error',
            'Das PDO-Datenbank-Backup ist fehlgeschlagen: '.$message
        ));
    }
}

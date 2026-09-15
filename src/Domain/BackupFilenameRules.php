<?php

declare(strict_types=1);

namespace Componist\Backup\Domain;

final class BackupFilenameRules
{
    public static function isValidTimestamp(string $timestamp): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}$/', $timestamp);
    }

    public static function isValidBackupFilename(string $filename): bool
    {
        $base = basename(str_replace('\\', '/', $filename));

        return (bool) preg_match('/^backup_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}\.(sql|zip)$/', $base);
    }

    public static function isValidZipBackupFilename(string $filename): bool
    {
        return (bool) preg_match('/^backup_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}\.zip$/', $filename);
    }
}

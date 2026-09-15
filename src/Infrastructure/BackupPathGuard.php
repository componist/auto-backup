<?php

declare(strict_types=1);

namespace Componist\Backup\Infrastructure;

use Componist\Backup\Domain\BackupFilenameRules;
use InvalidArgumentException;
use RuntimeException;

class BackupPathGuard
{
    public function rootDirectory(): string
    {
        $configured = (string) config('componist_backup.path', storage_path('backups'));
        $root = $this->normalizeRoot($configured);

        if (! is_dir($root) && ! @mkdir($root, 0755, true) && ! is_dir($root)) {
            throw new RuntimeException('Backup-Verzeichnis konnte nicht angelegt werden.');
        }

        $real = realpath($root);
        if ($real === false) {
            throw new RuntimeException('Backup-Verzeichnis ist nicht erreichbar.');
        }

        return $real;
    }

    public function assertBackupFilename(string $filename): string
    {
        if (! BackupFilenameRules::isValidBackupFilename($filename)) {
            throw new InvalidArgumentException('Ungültiger Backup-Dateiname.');
        }

        $base = basename(str_replace('\\', '/', $filename));

        return $this->assertInsideRoot($this->rootDirectory().DIRECTORY_SEPARATOR.$base);
    }

    /**
     * @return array{sql: string, zip: string}
     */
    public function backupPathsForTimestamp(string $timestamp): array
    {
        if (! BackupFilenameRules::isValidTimestamp($timestamp)) {
            throw new InvalidArgumentException('Ungültiger Zeitstempel.');
        }

        $root = $this->rootDirectory();
        $sqlName = "backup_{$timestamp}.sql";
        $zipName = "backup_{$timestamp}.zip";

        return [
            'sql' => $this->assertInsideRoot($root.DIRECTORY_SEPARATOR.$sqlName),
            'zip' => $this->assertInsideRoot($root.DIRECTORY_SEPARATOR.$zipName),
        ];
    }

    /**
     * @return list<string>
     */
    public function listBackupZipFiles(): array
    {
        $root = $this->rootDirectory();
        $entries = scandir($root);
        if ($entries === false) {
            return [];
        }

        $files = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (! BackupFilenameRules::isValidZipBackupFilename($entry)) {
                continue;
            }
            $full = $root.DIRECTORY_SEPARATOR.$entry;
            if (is_file($full)) {
                $files[] = $full;
            }
        }

        usort($files, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));

        return $files;
    }

    public function assertInsideRoot(string $path): string
    {
        $root = $this->rootDirectory();
        $rootNormalized = rtrim(str_replace('\\', '/', $root), '/');

        $realFile = realpath(dirname($path));
        $targetName = basename($path);
        $candidate = ($realFile !== false ? $realFile : dirname($path)).DIRECTORY_SEPARATOR.$targetName;
        $candidateNormalized = str_replace('\\', '/', $candidate);

        if ($candidateNormalized !== $rootNormalized && ! str_starts_with($candidateNormalized, $rootNormalized.'/')) {
            throw new InvalidArgumentException('Pfad liegt außerhalb des Backup-Verzeichnisses.');
        }

        return $candidate;
    }

    private function normalizeRoot(string $path): string
    {
        if ($path === '') {
            return storage_path('backups');
        }

        if (str_starts_with($path, DIRECTORY_SEPARATOR) || preg_match('#^[A-Za-z]:#', $path)) {
            return rtrim($path, DIRECTORY_SEPARATOR.'\\/');
        }

        return rtrim(storage_path($path), DIRECTORY_SEPARATOR.'\\/');
    }
}

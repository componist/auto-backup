<?php

declare(strict_types=1);

namespace Componist\Backup\Tests\Unit;

use Componist\Backup\Infrastructure\BackupPathGuard;
use Componist\Backup\Tests\TestCase;
use InvalidArgumentException;

class BackupPathGuardTest extends TestCase
{
    public function test_rejects_invalid_backup_filename(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new BackupPathGuard)->assertBackupFilename('../.env');
    }

    public function test_backup_paths_stay_inside_root(): void
    {
        $guard = new BackupPathGuard;
        $paths = $guard->backupPathsForTimestamp('2026-03-15_10-30-00');

        $this->assertStringStartsWith($guard->rootDirectory(), $paths['zip']);
        $this->assertStringEndsWith('backup_2026-03-15_10-30-00.zip', $paths['zip']);
    }

    public function test_lists_only_valid_zip_backups(): void
    {
        $root = (new BackupPathGuard)->rootDirectory();
        file_put_contents($root.DIRECTORY_SEPARATOR.'backup_2026-01-01_00-00-00.zip', 'zip');
        file_put_contents($root.DIRECTORY_SEPARATOR.'notes.txt', 'ignore');
        file_put_contents($root.DIRECTORY_SEPARATOR.'../escape.zip', 'bad');

        $files = (new BackupPathGuard)->listBackupZipFiles();

        $this->assertCount(1, $files);
        $this->assertStringEndsWith('backup_2026-01-01_00-00-00.zip', $files[0]);
    }
}

<?php

declare(strict_types=1);

namespace Componist\Backup\Tests\Unit\Domain;

use Componist\Backup\Domain\BackupFilenameRules;
use PHPUnit\Framework\TestCase;

class BackupFilenameRulesTest extends TestCase
{
    public function test_valid_timestamp_pattern(): void
    {
        $this->assertTrue(BackupFilenameRules::isValidTimestamp('2026-03-15_10-30-00'));
        $this->assertFalse(BackupFilenameRules::isValidTimestamp('2026-03-15'));
    }

    public function test_valid_backup_filename_pattern(): void
    {
        $this->assertTrue(BackupFilenameRules::isValidBackupFilename('backup_2026-03-15_10-30-00.zip'));
        $this->assertFalse(BackupFilenameRules::isValidBackupFilename('../.env'));
    }

    public function test_valid_zip_backup_filename_pattern(): void
    {
        $this->assertTrue(BackupFilenameRules::isValidZipBackupFilename('backup_2026-01-01_00-00-00.zip'));
        $this->assertFalse(BackupFilenameRules::isValidZipBackupFilename('notes.txt'));
    }
}

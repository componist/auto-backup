<?php

declare(strict_types=1);

namespace Componist\Backup\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->backupTestRoot = storage_path('framework/testing/componist-cli-backup');
        if (is_dir($this->backupTestRoot)) {
            foreach (glob($this->backupTestRoot.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }

        config([
            'componist_backup.path' => $this->backupTestRoot,
            'componist_backup.max_backups' => 3,
            'componist_backup.notify_email' => null,
            'componist_backup.settings.send_mail_by_success' => false,
        ]);
    }

    protected string $backupTestRoot;
}

<?php

declare(strict_types=1);

namespace Componist\Backup\Tests\Feature;

use Componist\Backup\Application\DatabaseBackupCredentials;
use Componist\Backup\Application\DatabaseBackupService;
use Componist\Backup\Infrastructure\PdoMysqlDumpService;
use Componist\Backup\Jobs\CreateDatabaseDumpJob;
use Componist\Backup\Infrastructure\BackupPathGuard;
use Componist\Backup\Tests\TestCase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Mockery;

class DatabaseBackupFeatureTest extends TestCase
{
    public function test_command_dispatches_queue_job_by_default(): void
    {
        Queue::fake();

        $this->artisan('componist:db-backup')
            ->assertSuccessful()
            ->expectsOutput('Backup-Job wurde in die Queue gestellt.');

        Queue::assertPushed(CreateDatabaseDumpJob::class);
    }

    public function test_sync_command_fails_when_credentials_incomplete(): void
    {
        config([
            'componist_backup.database' => '',
            'componist_backup.username' => '',
            'componist_backup.password' => '',
        ]);

        Notification::fake();

        $this->artisan('componist:db-backup --sync')
            ->assertFailed();
    }

    public function test_service_creates_zip_and_prunes_old_backups(): void
    {
        $guard = new BackupPathGuard;
        $root = $guard->rootDirectory();

        foreach (['2026-01-01_00-00-01', '2026-01-02_00-00-01', '2026-01-03_00-00-01', '2026-01-04_00-00-01'] as $index => $stamp) {
            $path = $root.DIRECTORY_SEPARATOR."backup_{$stamp}.zip";
            file_put_contents($path, "backup-{$index}");
            touch($path, strtotime('2026-01-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)));
        }

        config(['componist_backup.max_backups' => 2]);

        $dumpMock = Mockery::mock(PdoMysqlDumpService::class);
        $dumpMock->shouldReceive('dumpToFile')
            ->once()
            ->andReturnUsing(function (DatabaseBackupCredentials $credentials, string $destination): void {
                file_put_contents($destination, '-- dump');
            });

        $service = new DatabaseBackupService($dumpMock, $guard);

        config([
            'componist_backup.host' => '127.0.0.1',
            'componist_backup.port' => 3306,
            'componist_backup.database' => 'app_db',
            'componist_backup.username' => 'root',
            'componist_backup.password' => 'secret',
        ]);

        Notification::fake();

        $this->assertTrue($service->run());
        $this->assertCount(2, $guard->listBackupZipFiles());
    }

    public function test_job_delegates_to_service(): void
    {
        $dumpMock = Mockery::mock(PdoMysqlDumpService::class);
        $dumpMock->shouldReceive('dumpToFile')->never();

        $serviceMock = Mockery::mock(DatabaseBackupService::class);
        $serviceMock->shouldReceive('run')->once()->andReturn(true);

        $this->app->instance(DatabaseBackupService::class, $serviceMock);

        (new CreateDatabaseDumpJob)->handle($serviceMock);
    }
}

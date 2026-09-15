<?php

declare(strict_types=1);

namespace Componist\Backup;

use Componist\Backup\Application\DatabaseBackupService;
use Componist\Backup\Commands\DatabaseBackupCommand;
use Componist\Backup\Infrastructure\PdoMysqlDumpService;
use Componist\Backup\Infrastructure\BackupIdentifierGuard;
use Componist\Backup\Infrastructure\BackupPathGuard;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

class BackupServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/componist_backup.php', 'componist_backup');

        $this->app->singleton(BackupIdentifierGuard::class);
        $this->app->singleton(BackupPathGuard::class);
        $this->app->singleton(PdoMysqlDumpService::class);
        $this->app->singleton(DatabaseBackupService::class);
    }

    public function boot(): void
    {
        $this->commands([
            DatabaseBackupCommand::class,
        ]);

        $this->app->booted(function (): void {
            $schedule = $this->app->make(Schedule::class);
            $dailyAt = (string) config('componist_backup.backup_daily_at', '01:00');
            $schedule->command('componist:db-backup --sync')->dailyAt($dailyAt);
        });

        $this->publishes([
            __DIR__.'/../config/componist_backup.php' => config_path('componist_backup.php'),
        ], 'componist.backup');
    }
}

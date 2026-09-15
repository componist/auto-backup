<?php

declare(strict_types=1);

namespace Componist\Backup\Commands;

use Componist\Backup\Application\DatabaseBackupService;
use Componist\Backup\Jobs\CreateDatabaseDumpJob;
use Illuminate\Console\Command;

class DatabaseBackupCommand extends Command
{
    protected $signature = 'componist:db-backup {--sync : Backup synchron ausführen statt in die Queue zu stellen}';

    protected $description = 'Erstellt ein MySQL-Backup als ZIP und löscht alte Backups automatisch';

    public function handle(DatabaseBackupService $service): int
    {
        if ($this->option('sync')) {
            return $service->run() ? self::SUCCESS : self::FAILURE;
        }

        CreateDatabaseDumpJob::dispatch();

        $this->info('Backup-Job wurde in die Queue gestellt.');

        return self::SUCCESS;
    }
}

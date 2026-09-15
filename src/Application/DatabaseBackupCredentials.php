<?php

declare(strict_types=1);

namespace Componist\Backup\Application;

final class DatabaseBackupCredentials
{
    public function __construct(
        public readonly string $host,
        public readonly int $port,
        public readonly string $database,
        public readonly string $user,
        public readonly string $password,
    ) {}

    public function isComplete(): bool
    {
        return $this->host !== ''
            && $this->database !== ''
            && $this->user !== ''
            && $this->password !== '';
    }

    public static function fromConfig(): self
    {
        return new self(
            host: (string) config('componist_backup.host', config('database.connections.mysql.host', '127.0.0.1')),
            port: (int) config('componist_backup.port', config('database.connections.mysql.port', 3306)),
            database: (string) config('componist_backup.database', config('database.connections.mysql.database', '')),
            user: (string) config('componist_backup.username', config('database.connections.mysql.username', '')),
            password: (string) config('componist_backup.password', config('database.connections.mysql.password', '')),
        );
    }
}

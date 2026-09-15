<?php

declare(strict_types=1);

namespace Componist\Backup\Infrastructure;

use InvalidArgumentException;

class BackupIdentifierGuard
{
    public function assertHost(string $host): void
    {
        $host = trim($host);

        if ($host === '' || ! preg_match('/^[A-Za-z0-9._:-]{1,255}$/', $host)) {
            throw new InvalidArgumentException('Host ist ungültig.');
        }
    }

    public function assertPort(int $port): void
    {
        if ($port < 1 || $port > 65535) {
            throw new InvalidArgumentException('Port ist ungültig.');
        }
    }

    public function assertDatabase(string $database): void
    {
        if ($database === '' || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $database)) {
            throw new InvalidArgumentException('Datenbankname ist ungültig.');
        }
    }

    public function assertUser(string $user): void
    {
        if ($user === '' || ! preg_match('/^[A-Za-z0-9_@.-]{1,80}$/', $user)) {
            throw new InvalidArgumentException('Datenbankbenutzer ist ungültig.');
        }
    }

    public function assertTable(string $table): void
    {
        $this->assertIdentifier($table, 'Tabellenname');
    }

    public function assertIdentifier(string $identifier, string $label = 'Identifier'): void
    {
        if ($identifier === '' || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $identifier)) {
            throw new InvalidArgumentException("{$label} ist ungültig.");
        }
    }

    public function quote(string $identifier): string
    {
        $this->assertIdentifier($identifier);

        return '`'.str_replace('`', '``', $identifier).'`';
    }
}

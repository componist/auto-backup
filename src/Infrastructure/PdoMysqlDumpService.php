<?php

declare(strict_types=1);

namespace Componist\Backup\Infrastructure;

use Componist\Backup\Application\DatabaseBackupCredentials;
use Componist\Backup\Infrastructure\BackupIdentifierGuard;
use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;

class PdoMysqlDumpService
{
    public function __construct(
        private readonly BackupIdentifierGuard $identifiers,
    ) {}

    public function dumpToFile(DatabaseBackupCredentials $credentials, string $destination): void
    {
        $pdo = $this->connect($credentials);
        $handle = fopen($destination, 'wb');

        if ($handle === false) {
            throw new RuntimeException('SQL-Datei konnte nicht geschrieben werden.');
        }

        try {
            fwrite($handle, "-- MySQL dump\nSET FOREIGN_KEY_CHECKS=0;\n\n");

            foreach ($this->tables($pdo) as $table) {
                try {
                    $this->identifiers->assertTable($table);
                } catch (InvalidArgumentException) {
                    continue;
                }

                $quoted = $this->identifiers->quote($table);

                $create = $pdo->query('SHOW CREATE TABLE '.$quoted);
                $createRow = $create === false ? false : $create->fetch(PDO::FETCH_ASSOC);
                $createSql = is_array($createRow) ? (string) ($createRow['Create Table'] ?? '') : '';

                fwrite($handle, 'DROP TABLE IF EXISTS '.$quoted.";\n");
                if ($createSql !== '') {
                    fwrite($handle, $createSql.";\n\n");
                }

                $rows = $pdo->query('SELECT * FROM '.$quoted);
                if ($rows === false) {
                    continue;
                }

                while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                    $columns = implode(', ', array_map(
                        fn (string $column): string => $this->identifiers->quote($column),
                        array_keys($row)
                    ));
                    $values = implode(', ', array_map(
                        static fn (mixed $value): string => $value === null ? 'NULL' : $pdo->quote((string) $value),
                        array_values($row)
                    ));
                    fwrite($handle, 'INSERT INTO '.$quoted.' ('.$columns.') VALUES ('.$values.");\n");
                }

                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }
    }

    public function test(DatabaseBackupCredentials $credentials): bool
    {
        try {
            $this->connect($credentials)->query('SELECT 1');

            return true;
        } catch (InvalidArgumentException|PDOException) {
            return false;
        }
    }

    /**
     * @return list<string>
     */
    private function tables(PDO $pdo): array
    {
        $statement = $pdo->query('SHOW TABLES');
        if ($statement === false) {
            return [];
        }

        $tables = [];
        while ($row = $statement->fetch(PDO::FETCH_NUM)) {
            $table = (string) ($row[0] ?? '');
            if ($table !== '') {
                $tables[] = $table;
            }
        }

        return $tables;
    }

    private function connect(DatabaseBackupCredentials $credentials): PDO
    {
        $this->identifiers->assertHost($credentials->host);
        $this->identifiers->assertPort($credentials->port);
        $this->identifiers->assertDatabase($credentials->database);
        $this->identifiers->assertUser($credentials->user);

        return new PDO(
            'mysql:host='.$credentials->host.';port='.$credentials->port.';dbname='.$credentials->database.';charset=utf8mb4',
            $credentials->user,
            $credentials->password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 30,
            ]
        );
    }
}

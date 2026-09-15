<?php

declare(strict_types=1);

namespace Componist\Backup\Tests\Unit;

use Componist\Backup\Infrastructure\BackupIdentifierGuard;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class BackupIdentifierGuardTest extends TestCase
{
    private BackupIdentifierGuard $guard;

    protected function setUp(): void
    {
        parent::setUp();
        $this->guard = new BackupIdentifierGuard;
    }

    public function test_rejects_invalid_host(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->guard->assertHost('host; rm -rf /');
    }

    public function test_rejects_invalid_table_name(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->guard->quote('users; drop');
    }

    public function test_quotes_valid_identifier(): void
    {
        $this->assertSame('`invoices`', $this->guard->quote('invoices'));
    }

    public function test_rejects_invalid_port(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->guard->assertPort(70000);
    }
}

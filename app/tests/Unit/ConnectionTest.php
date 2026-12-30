<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Database\Connection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Connection::class)]
final class ConnectionTest extends TestCase
{
    private const string PASSWORD = 'unit-test-password-must-not-leak';

    /** @var array<string, mixed> */
    private array $envBackup;

    protected function setUp(): void
    {
        $this->envBackup = $_ENV;
        self::resetSingleton();

        // Port 1 on loopback refuses at once, so the failure path is fast and needs no database.
        $_ENV['MYSQL_HOST'] = '127.0.0.1';
        $_ENV['MYSQL_PORT'] = '1';
        $_ENV['MYSQL_DATABASE'] = 'none';
        $_ENV['MYSQL_USER'] = 'nobody';
        $_ENV['MYSQL_PASSWORD'] = self::PASSWORD;
    }

    protected function tearDown(): void
    {
        $_ENV = $this->envBackup;
        self::resetSingleton();
    }

    public function testUnreachableServerRaisesPdoExceptionWithAnIntegerCode(): void
    {
        try {
            Connection::getInstance();
            self::fail('Expected a PDOException for an unreachable server.');
        } catch (\PDOException $exception) {
            self::assertIsInt($exception->getCode());
            self::assertNotSame(0, $exception->getCode());
            self::assertStringNotContainsString(self::PASSWORD, $exception->getMessage());
            self::assertStringNotContainsString(self::PASSWORD, $exception->getTraceAsString());
        }
    }

    public function testFailedConnectionIsNotCachedSoTheNextCallRetries(): void
    {
        $attempts = 0;
        for ($i = 0; $i < 2; $i++) {
            try {
                Connection::getInstance();
            } catch (\PDOException) {
                $attempts++;
            }
        }

        self::assertSame(2, $attempts);
        self::assertNull((new \ReflectionClass(Connection::class))->getStaticPropertyValue('instance'));
    }

    private static function resetSingleton(): void
    {
        (new \ReflectionClass(Connection::class))->setStaticPropertyValue('instance', null);
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Database\Connection;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Connection::class)]
final class ConnectionIntegrationTest extends DatabaseTestCase
{
    public function testGetInstanceReturnsTheSameConnectionEveryTime(): void
    {
        $first = Connection::getInstance();

        self::assertSame($first, Connection::getInstance());
        self::assertSame($first->getPdo(), Connection::getInstance()->getPdo());
    }

    public function testPdoIsConfiguredForExceptionsAndAssociativeRows(): void
    {
        $pdo = Connection::getInstance()->getPdo();

        self::assertSame(\PDO::ERRMODE_EXCEPTION, $pdo->getAttribute(\PDO::ATTR_ERRMODE));
        self::assertSame(\PDO::FETCH_ASSOC, $pdo->getAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE));
        self::assertSame(['id' => 1, 'name' => 'French'], $pdo->query('SELECT id, name FROM language WHERE id = 1')->fetch());
    }

    public function testConnectionUsesTheConfiguredDatabaseAndUtf8mb4(): void
    {
        $pdo = Connection::getInstance()->getPdo();

        self::assertSame(self::settings()['MYSQL_DATABASE'], $pdo->query('SELECT DATABASE()')->fetchColumn());
        self::assertSame('utf8mb4', $pdo->query('SELECT @@character_set_connection')->fetchColumn());
        self::assertSame('😀', $pdo->query("SELECT CONVERT(X'F09F9880' USING utf8mb4)")->fetchColumn());
    }

    public function testWrongPasswordRaisesAccessDeniedWithoutLeakingThePassword(): void
    {
        $wrong = 'definitely-wrong-' . bin2hex(random_bytes(4));
        $_ENV['MYSQL_PASSWORD'] = $wrong;

        try {
            Connection::getInstance();
            self::fail('Expected a PDOException for a wrong password.');
        } catch (\PDOException $exception) {
            self::assertSame(1045, $exception->getCode());
            self::assertStringContainsString('Access denied', $exception->getMessage());
            self::assertStringNotContainsString($wrong, $exception->getMessage());
            self::assertStringNotContainsString($wrong, $exception->getTraceAsString());
        }
    }
}

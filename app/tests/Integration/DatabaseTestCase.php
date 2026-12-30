<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Database\Connection;
use PHPUnit\Framework\TestCase;

/**
 * Base for tests that need the real MySQL database.
 *
 * The connection settings come from the MYSQL_HOST, MYSQL_PORT, MYSQL_DATABASE, MYSQL_USER and MYSQL_PASSWORD
 * environment variables (the same names the application reads). Each test class starts from a fresh copy of
 * sql/docker-php.sql, so the tests do not depend on each other or on manual seeding.
 *
 * These tests never skip: if the database is unreachable they fail. Run only `--testsuite unit` when no
 * database is available.
 */
abstract class DatabaseTestCase extends TestCase
{
    private const array SETTINGS = ['MYSQL_HOST', 'MYSQL_PORT', 'MYSQL_DATABASE', 'MYSQL_USER', 'MYSQL_PASSWORD'];

    /** @var array<string, mixed> */
    private array $envBackup;

    public static function setUpBeforeClass(): void
    {
        $settings = self::settings();
        $pdo = new \PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $settings['MYSQL_HOST'], $settings['MYSQL_PORT'], $settings['MYSQL_DATABASE']),
            $settings['MYSQL_USER'],
            $settings['MYSQL_PASSWORD'],
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION],
        );

        $schema = file_get_contents(dirname(__DIR__, 3) . '/sql/docker-php.sql');
        self::assertIsString($schema, 'sql/docker-php.sql must be readable');

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $pdo->exec('DROP TABLE IF EXISTS `translation`, `language`');
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        $pdo->exec($schema);

        // A multi-statement exec() can hide a failure in a later statement, so check the seed explicitly.
        self::assertSame(3, (int) $pdo->query('SELECT COUNT(*) FROM `language`')->fetchColumn());
        self::assertSame(3, (int) $pdo->query('SELECT COUNT(*) FROM `translation`')->fetchColumn());
    }

    protected function setUp(): void
    {
        $this->envBackup = $_ENV;
        foreach (self::settings() as $name => $value) {
            $_ENV[$name] = $value;
        }
        self::resetConnection();
    }

    protected function tearDown(): void
    {
        $_ENV = $this->envBackup;
        self::resetConnection();
    }

    protected static function resetConnection(): void
    {
        (new \ReflectionClass(Connection::class))->setStaticPropertyValue('instance', null);
    }

    /**
     * @return array<string, string>
     */
    protected static function settings(): array
    {
        $settings = [];
        foreach (self::SETTINGS as $name) {
            $value = getenv($name);
            if ($value === false || $value === '') {
                self::fail(sprintf('Integration tests need the %s environment variable.', $name));
            }
            $settings[$name] = $value;
        }

        return $settings;
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Model\Language;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Language::class)]
final class LanguageTest extends TestCase
{
    public function testTableConstantNamesTheLanguageTable(): void
    {
        self::assertSame('language', Language::TABLE);
    }

    public function testGettersReturnTheHydratedValues(): void
    {
        $language = self::hydrate(['id' => 42, 'name' => 'French']);

        self::assertSame(42, $language->getId());
        self::assertSame('French', $language->getName());
    }

    public function testGettersKeepUnicodeNamesIntact(): void
    {
        $language = self::hydrate(['id' => 7, 'name' => 'Azərbaycan dili']);

        self::assertSame(7, $language->getId());
        self::assertSame('Azərbaycan dili', $language->getName());
    }

    public function testStateIsPrivateSoOnlyHydrationCanSetIt(): void
    {
        $reflection = new \ReflectionClass(Language::class);

        self::assertTrue($reflection->getProperty('id')->isPrivate());
        self::assertTrue($reflection->getProperty('name')->isPrivate());
    }

    /**
     * Mirrors PDO::FETCH_CLASS, which writes private properties before the constructor runs.
     *
     * @param array{id: int, name: string} $row
     */
    private static function hydrate(array $row): Language
    {
        $reflection = new \ReflectionClass(Language::class);
        $language = $reflection->newInstanceWithoutConstructor();
        foreach ($row as $property => $value) {
            $reflection->getProperty($property)->setValue($language, $value);
        }

        return $language;
    }
}

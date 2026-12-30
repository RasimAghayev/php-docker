<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Model\Translation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Translation::class)]
final class TranslationTest extends TestCase
{
    public function testGettersReturnTheHydratedValues(): void
    {
        $translation = self::hydrate([
            'id' => 3,
            'translation_id' => 11,
            'phrase' => 'hello',
            'translation' => 'hola',
        ]);

        self::assertSame(3, $translation->getId());
        self::assertSame(11, $translation->getTranslationId());
        self::assertSame('hello', $translation->getPhrase());
        self::assertSame('hola', $translation->getTranslation());
    }

    public function testGettersDoNotMixUpPhraseAndTranslation(): void
    {
        $translation = self::hydrate([
            'id' => 1,
            'translation_id' => 2,
            'phrase' => 'good morning',
            'translation' => 'guten Morgen',
        ]);

        self::assertNotSame($translation->getPhrase(), $translation->getTranslation());
        self::assertNotSame($translation->getId(), $translation->getTranslationId());
    }

    /**
     * @param array{id: int, translation_id: int, phrase: string, translation: string} $row
     */
    private static function hydrate(array $row): Translation
    {
        $reflection = new \ReflectionClass(Translation::class);
        $translation = $reflection->newInstanceWithoutConstructor();
        foreach ($row as $property => $value) {
            $reflection->getProperty($property)->setValue($translation, $value);
        }

        return $translation;
    }
}

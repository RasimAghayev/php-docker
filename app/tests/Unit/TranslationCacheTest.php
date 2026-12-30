<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Cache\TranslationCache;
use App\Repository\TranslationRepository;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

#[CoversClass(TranslationCache::class)]
final class TranslationCacheTest extends TestCase
{
    public function testCacheMissAsksTheRepositoryWithTheGivenLanguageAndPhrase(): void
    {
        $repository = $this->createMock(TranslationRepository::class);
        $repository->expects(self::once())
            ->method('findForLanguage')
            ->with(1, 'hello')
            ->willReturn('bonjour');

        $cache = new TranslationCache(new ArrayAdapter(), $repository);

        self::assertSame('bonjour', $cache->findForLanguage(1, 'hello'));
    }

    public function testCacheHitIsServedWithoutTheRepository(): void
    {
        $adapter = new ArrayAdapter();
        $warm = $this->createStub(TranslationRepository::class);
        $warm->method('findForLanguage')->willReturn('bonjour');
        (new TranslationCache($adapter, $warm))->findForLanguage(1, 'hello');

        $cold = $this->createMock(TranslationRepository::class);
        $cold->expects(self::never())->method('findForLanguage');

        self::assertSame('bonjour', (new TranslationCache($adapter, $cold))->findForLanguage(1, 'hello'));
    }

    public function testSamePhraseInDifferentLanguagesIsCachedSeparately(): void
    {
        $repository = $this->createMock(TranslationRepository::class);
        $repository->expects(self::exactly(2))
            ->method('findForLanguage')
            ->willReturnCallback(static fn (int $languageId, string $phrase): ?string => match ($languageId) {
                1 => 'bonjour',
                2 => 'hallo',
                default => null,
            });
        $cache = new TranslationCache(new ArrayAdapter(), $repository);

        self::assertSame('bonjour', $cache->findForLanguage(1, 'hello'));
        self::assertSame('hallo', $cache->findForLanguage(2, 'hello'));
        self::assertSame('bonjour', $cache->findForLanguage(1, 'hello'));
    }

    public function testDifferentPhrasesInOneLanguageAreCachedSeparately(): void
    {
        $repository = $this->createMock(TranslationRepository::class);
        $repository->expects(self::exactly(2))
            ->method('findForLanguage')
            ->willReturnCallback(static fn (int $languageId, string $phrase): ?string => match ($phrase) {
                'hello' => 'bonjour',
                'goodbye' => 'au revoir',
                default => null,
            });
        $cache = new TranslationCache(new ArrayAdapter(), $repository);

        self::assertSame('bonjour', $cache->findForLanguage(1, 'hello'));
        self::assertSame('au revoir', $cache->findForLanguage(1, 'goodbye'));
        self::assertSame('au revoir', $cache->findForLanguage(1, 'goodbye'));
    }

    public function testMissingTranslationIsCachedAsNullAndNotLookedUpAgain(): void
    {
        $repository = $this->createMock(TranslationRepository::class);
        $repository->expects(self::once())->method('findForLanguage')->with(99, 'missing')->willReturn(null);
        $cache = new TranslationCache(new ArrayAdapter(), $repository);

        self::assertNull($cache->findForLanguage(99, 'missing'));
        self::assertNull($cache->findForLanguage(99, 'missing'));
    }

    /**
     * PSR-6 reserves {}()/\@: in cache keys; a user phrase containing them must still be translatable.
     */
    #[DataProvider('phrasesWithReservedCharacters')]
    public function testPhrasesWithCacheReservedCharactersAreLookedUp(string $phrase): void
    {
        $repository = $this->createMock(TranslationRepository::class);
        $repository->expects(self::once())->method('findForLanguage')->with(1, $phrase)->willReturn('ok');
        $cache = new TranslationCache(new ArrayAdapter(), $repository);

        self::assertSame('ok', $cache->findForLanguage(1, $phrase));
        self::assertSame('ok', $cache->findForLanguage(1, $phrase));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function phrasesWithReservedCharacters(): iterable
    {
        yield 'colon' => ['time: now'];
        yield 'slash' => ['and/or'];
        yield 'backslash' => ['C:\\path'];
        yield 'at sign' => ['me@example.com'];
        yield 'braces' => ['{name}'];
        yield 'parentheses' => ['(aside)'];
        yield 'empty string' => [''];
        yield 'long phrase' => [str_repeat('a', 255)];
    }

    public function testPhrasesThatDifferOnlyInReservedCharactersDoNotCollide(): void
    {
        $repository = $this->createMock(TranslationRepository::class);
        $repository->expects(self::exactly(2))
            ->method('findForLanguage')
            ->willReturnCallback(static fn (int $languageId, string $phrase): string => 'T(' . $phrase . ')');
        $cache = new TranslationCache(new ArrayAdapter(), $repository);

        self::assertSame('T(a:b)', $cache->findForLanguage(1, 'a:b'));
        self::assertSame('T(a/b)', $cache->findForLanguage(1, 'a/b'));
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Cache\TranslationCache;
use App\Database\Connection;
use App\Model\Language;
use App\Repository\LanguageRepository;
use App\Repository\Repository;
use App\Repository\TranslationRepository;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

#[CoversClass(Repository::class)]
#[CoversClass(LanguageRepository::class)]
#[CoversClass(TranslationRepository::class)]
#[CoversClass(TranslationCache::class)]
#[UsesClass(Connection::class)]
#[UsesClass(Language::class)]
final class RepositoryIntegrationTest extends DatabaseTestCase
{
    public function testFindAllReturnsEverySeededLanguageAsAModel(): void
    {
        $languages = (new LanguageRepository())->findAll();

        self::assertCount(3, $languages);
        self::assertContainsOnlyInstancesOf(Language::class, $languages);

        $byId = [];
        foreach ($languages as $language) {
            $byId[$language->getId()] = $language->getName();
        }
        ksort($byId);
        self::assertSame([1 => 'French', 2 => 'German', 3 => 'Spanish'], $byId);
    }

    #[DataProvider('knownTranslations')]
    public function testFindForLanguageReturnsTheTranslationForThatLanguage(int $languageId, string $expected): void
    {
        self::assertSame($expected, (new TranslationRepository())->findForLanguage($languageId, 'hello'));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function knownTranslations(): iterable
    {
        yield 'French' => [1, 'bonjour'];
        yield 'German' => [2, 'hallo'];
        yield 'Spanish' => [3, 'hola'];
    }

    #[DataProvider('unknownLookups')]
    public function testFindForLanguageReturnsNullWhenNothingMatches(int $languageId, string $phrase): void
    {
        self::assertNull((new TranslationRepository())->findForLanguage($languageId, $phrase));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function unknownLookups(): iterable
    {
        yield 'unknown phrase' => [1, 'goodbye'];
        yield 'unknown language' => [99, 'hello'];
        yield 'empty phrase' => [1, ''];
        yield 'negative language id' => [-1, 'hello'];
        yield 'reserved cache characters' => [1, 'a:b/c@d'];
    }

    public function testPhraseIsBoundAsDataNotSql(): void
    {
        $repository = new TranslationRepository();

        self::assertNull($repository->findForLanguage(1, "hello' OR '1'='1"));
        self::assertNull($repository->findForLanguage(1, "x'; DROP TABLE translation; -- "));
        self::assertSame('bonjour', $repository->findForLanguage(1, 'hello'));
    }

    public function testCacheOverTheRealRepositoryTranslatesAndRemembersMisses(): void
    {
        $cache = new TranslationCache(new ArrayAdapter(), new TranslationRepository());

        self::assertSame('hola', $cache->findForLanguage(3, 'hello'));
        self::assertNull($cache->findForLanguage(3, 'time: now'));
        self::assertNull($cache->findForLanguage(3, 'time: now'));
    }
}

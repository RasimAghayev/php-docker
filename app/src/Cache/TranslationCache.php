<?php

namespace App\Cache;

use App\Repository\TranslationRepository;
use Symfony\Contracts\Cache\CacheInterface;

class TranslationCache
{
    private TranslationRepository $repository;
    private CacheInterface $cache;

    public function __construct(CacheInterface $cache, TranslationRepository $repository)
    {
        $this->cache = $cache;
        $this->repository = $repository;
    }

    public function findForLanguage(int $languageId, string $phrase): ?string
    {
        // PSR-6 reserves the characters {}()/\@: in keys, and user phrases may contain them.
        // Hashing the phrase keeps every key valid and of fixed length.
        $key = sprintf('translation.%d.%s', $languageId, hash('sha256', $phrase));

        return $this->cache->get($key, function () use ($languageId, $phrase): ?string {
            return $this->repository->findForLanguage($languageId, $phrase);
        });
    }
}

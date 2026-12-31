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
        $key = sprintf("translation;%d;%s", $languageId, $phrase);

        return $this->cache->get($key, function (\Symfony\Contracts\Cache\ItemInterface $item) use ($languageId, $phrase) {
            return $this->repository->findForLanguage($languageId, $phrase);
        });
    }
}
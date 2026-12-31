<?php

namespace App\Cache;

use App\Repository\TranslationRepository;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Component\Cache\Adapter\AdapterInterface;

class TranslationCache
{
    private TranslationRepository $repository;
    private AdapterInterface $cache;

    public function __construct(AdapterInterface $cache, TranslationRepository $repository)
    {
        $this->cache = $cache;
        $this->repository = $repository;
    }

    public function findForLanguage(int $languageId, string $phrase): ?string
    {
        $key = sprintf("translation;%d;%s", $languageId, $phrase);

         // Callable type per AdapterInterface is \Psr\Cache\CacheItemInterface, but ArrayAdapter and most support Symfony\Contracts\Cache\ItemInterface as well. This works with all built-in adapters.
         return $this->cache->get($key, function (\Symfony\Contracts\Cache\ItemInterface $item) use ($languageId, $phrase) {


            return $this->repository->findForLanguage($languageId, $phrase);
        });
    }
}
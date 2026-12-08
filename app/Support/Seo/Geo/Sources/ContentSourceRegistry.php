<?php

namespace App\Support\Seo\Geo\Sources;

use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;

/** Kayıtlı içerik kaynakları; yeni içerik türleri `register()` ile eklenir. */
#[Singleton]
final class ContentSourceRegistry
{
    /** @var array<string, ContentSource> */
    private array $sources = [];

    /** Katalog ve site bilgisi kaynakları her zaman kayıtlıdır; yeni içerik türleri ek kaynak kaydeder. */
    public function __construct()
    {
        foreach ([new PlanContentSource, new ModuleContentSource, new SiteInfoSource] as $source) {
            $this->register($source);
        }
    }

    public function register(ContentSource $source): void
    {
        $this->sources[$source->key()] = $source;
    }

    /** @return Collection<string, ContentSource> */
    public function all(): Collection
    {
        return collect($this->sources);
    }

    /**
     * Ayarda seçili kaynakları ayardaki sırayla verir.
     *
     * @param  list<string>  $keys
     * @return Collection<int, ContentSource>
     */
    public function ordered(array $keys): Collection
    {
        return collect($keys)->map(fn (string $key): ?ContentSource => $this->sources[$key] ?? null)->filter()->values();
    }
}

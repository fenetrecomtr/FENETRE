<?php

namespace App\Services\Search\Panel;

/**
 * Kayıt aramasının sonucu: varlık türüne göre gruplanmış sonuçlar ve durum bayrakları.
 */
final readonly class SearchResults
{
    /**
     * @param  array<string, list<SearchHit>>  $groups  Varlık türü değeri => sonuçlar (yalnız dolu gruplar).
     * @param  bool  $rateLimited  Kullanıcı dakikalık arama sınırını aştı; arama yapılmadı.
     * @param  bool  $degraded  Harici arama motoruna ulaşılamadı; arama veritabanı motoruyla yapıldı.
     */
    public function __construct(
        public array $groups = [],
        public bool $rateLimited = false,
        public bool $degraded = false,
    ) {}

    public function isEmpty(): bool
    {
        return $this->groups === [];
    }

    public function count(): int
    {
        return array_sum(array_map('count', $this->groups));
    }
}

<?php

namespace App\Site\Search\Data;

/** Bir sorgunun sonuçları: türe göre gruplanmış ve (tür seçiliyse) sayfalanmış. */
final readonly class SearchResults
{
    /**
     * @param  array<string, list<SearchHit>>  $groups  Tür => bu sayfada gösterilen sonuçlar.
     * @param  array<string, int>  $totals  Tür => toplam sonuç sayısı.
     * @param  list<string>  $tokens  Vurgulanacak, katlanmış sorgu sözcükleri.
     */
    public function __construct(
        public string $query,
        public array $groups,
        public array $totals,
        public array $tokens,
        public int $page = 1,
        public int $lastPage = 1,
        public bool $tooShort = false,
    ) {}

    public function total(): int
    {
        return array_sum($this->totals);
    }

    public function isEmpty(): bool
    {
        return $this->total() === 0;
    }
}

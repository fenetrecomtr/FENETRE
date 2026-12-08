<?php

namespace App\Site\Search\Engines;

use App\Site\Search\Data\SearchDocumentData;
use App\Site\Search\Data\SearchHit;

/**
 * Site araması motor sözleşmesi. Gerçek kaynak `site_search_documents` tablosudur; motor yalnız sorguyu yanıtlar
 * ve (harici motorda) belgeyi kendi dizinine yansıtır. Motor seçimi `SCOUT_DRIVER` ile yapılır: `meilisearch`
 * canlı, `database` geliştirme ve test içindir.
 */
interface SearchEngine
{
    /** Belgeyi motor dizinine yazar (tablo satırı zaten yazılmıştır). */
    public function index(SearchDocumentData $document): void;

    /** Belgeyi motor dizininden siler. */
    public function remove(string $key): void;

    /**
     * Motor dizinini verilen belgelerle baştan kurar.
     *
     * @param  iterable<SearchDocumentData>  $documents
     */
    public function rebuild(iterable $documents): void;

    /**
     * @param  list<list<string>>  $groups  Sorgu sözcükleri; her biri kendi eş anlamlılarıyla (herhangi biri eşleşirse sözcük eşleşir).
     * @param  string|null  $type  Tür süzgeci (`page|post|catalog|faq`); null = hepsi.
     * @return list<SearchHit> Alaka sırasıyla, en çok `$limit` sonuç.
     */
    public function search(string $locale, array $groups, ?string $type, int $limit): array;
}

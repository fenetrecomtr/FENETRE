<?php

namespace App\Services\Support\Portal;

/** Yazılan konuya göre bilgi bankası makalesi önerir (talep açılmadan çözüm: deflection). */
interface ArticleSuggester
{
    /** @return list<ArticleSuggestion> */
    public function suggest(string $query, string $locale): array;
}

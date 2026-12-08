<?php

namespace App\Site\Search;

use App\Site\Settings\SiteSettings;

/**
 * Meilisearch dizin ayarlarını üretir: aranabilir/süzgeç/sıralanabilir alanlar, yazım hatası toleransı ve
 * yöneticinin tanımladığı eş anlamlılar ile durdurma sözcükleri (`SiteSettings`). Tek dizin tüm dilleri taşıdığından
 * dil başına listeler birleştirilir; sözcükler arama sözcükleriyle aynı biçimde katlanır.
 */
final class SearchSettingsApplier
{
    public function __construct(
        private readonly SiteSettings $settings,
        private readonly QueryNormalizer $normalizer,
    ) {}

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [
            'searchableAttributes' => ['title', 'headings', 'tags', 'excerpt', 'body'],
            'filterableAttributes' => ['locale', 'doc_type'],
            'sortableAttributes' => ['published_at'],
            'typoTolerance' => ['enabled' => true],
            'synonyms' => $this->synonyms(),
            'stopWords' => $this->stopWords(),
        ];
    }

    /**
     * Eş anlamlı grup listesinden "sözcük -> diğerleri" haritası.
     *
     * @return array<string, list<string>>
     */
    public function synonyms(): array
    {
        $map = [];

        foreach ($this->settings->search_synonyms as $groups) {
            foreach ($groups as $group) {
                $words = array_values(array_unique(array_filter(array_map($this->normalizer->fold(...), $group))));

                foreach ($words as $word) {
                    $map[$word] = array_values(array_unique([...($map[$word] ?? []), ...array_diff($words, [$word])]));
                }
            }
        }

        return $map;
    }

    /** @return list<string> */
    public function stopWords(): array
    {
        $words = [];

        foreach ($this->settings->search_stopwords as $list) {
            array_push($words, ...array_map($this->normalizer->fold(...), $list));
        }

        return array_values(array_unique(array_filter($words)));
    }
}

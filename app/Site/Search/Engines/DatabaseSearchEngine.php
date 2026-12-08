<?php

namespace App\Site\Search\Engines;

use App\Models\Cms\SiteSearchDocument;
use App\Site\Search\Data\SearchDocumentData;
use App\Site\Search\Data\SearchHit;
use App\Site\Search\QueryNormalizer;

/**
 * Veritabanı motoru: dizin tablosu üzerinde sözcük başı eşleşmesi ve alan ağırlıklı puanlama.
 *
 * Eşleşme katlanmış metinde (`QueryNormalizer`) yapılır: aksan ve Türkçe harf duyarsızdır. Sözcük başı eşleşmesi
 * (`% kök%`) çekim eklerini kapsar (`fiyat` -> `fiyatlarımız`). Önce adaylar SQL ile daraltılır, sonra puanlanır:
 * başlık > başlıklar > etiketler > özet > gövde; tüm sözcükleri içeren belgeler öne geçer.
 */
final class DatabaseSearchEngine implements SearchEngine
{
    /** SQL ile alınan en çok aday sayısı. */
    private const CANDIDATE_LIMIT = 300;

    private const WEIGHT_TITLE = 10;

    private const WEIGHT_HEADINGS = 6;

    private const WEIGHT_TAGS = 5;

    private const WEIGHT_EXCERPT = 3;

    private const WEIGHT_BODY_PER_HIT = 1;

    private const BODY_HITS_CAP = 5;

    private const BONUS_ALL_TERMS = 20;

    private const BONUS_PHRASE_IN_TITLE = 8;

    public function __construct(private readonly QueryNormalizer $normalizer) {}

    /** Tablo satırı dizinin kendisidir; yapılacak ek iş yok. */
    public function index(SearchDocumentData $document): void {}

    public function remove(string $key): void {}

    public function rebuild(iterable $documents): void {}

    public function search(string $locale, array $groups, ?string $type, int $limit): array
    {
        if ($groups === []) {
            return [];
        }

        $candidates = SiteSearchDocument::query()
            ->where('locale', $locale)
            ->when($type !== null, fn ($query) => $query->where('doc_type', $type))
            ->where(function ($query) use ($groups): void {
                foreach ($groups as $alternatives) {
                    foreach ($alternatives as $term) {
                        $query->orWhere('search_text', 'like', '% '.$term.'%');
                    }
                }
            })
            ->orderByDesc('published_at')
            ->limit(self::CANDIDATE_LIMIT)
            ->get();

        $scored = [];

        foreach ($candidates as $document) {
            [$score, $matchedGroups] = $this->score($document, $groups);

            if ($matchedGroups > 0) {
                $scored[] = ['document' => $document, 'score' => $score, 'complete' => $matchedGroups === count($groups)];
            }
        }

        // Tüm sözcükleri içeren belge varsa kısmi eşleşmeler elenir; yoksa kısmi eşleşmeler gösterilir.
        if (collect($scored)->contains('complete', true)) {
            $scored = array_filter($scored, fn (array $row): bool => $row['complete']);
        }

        usort($scored, fn (array $a, array $b): int => [$b['score'], $b['document']->published_at] <=> [$a['score'], $a['document']->published_at]);

        return array_map(fn (array $row): SearchHit => new SearchHit(
            docType: $row['document']->doc_type,
            title: $row['document']->title,
            urlPath: $row['document']->url_path,
            excerpt: $row['document']->excerpt,
            body: $row['document']->body,
            score: (float) $row['score'],
        ), array_slice($scored, 0, $limit));
    }

    /**
     * @param  list<list<string>>  $groups
     * @return array{0: int, 1: int} Puan ve eşleşen sözcük sayısı.
     */
    private function score(SiteSearchDocument $document, array $groups): array
    {
        $title = ' '.$this->normalizer->fold($document->title);
        $headings = ' '.$this->normalizer->fold((string) $document->headings);
        $tags = ' '.$this->normalizer->fold((string) $document->tags);
        $excerpt = ' '.$this->normalizer->fold($document->excerpt);
        $score = $document->boost;
        $matched = 0;

        foreach ($groups as $alternatives) {
            $best = 0;

            foreach ($alternatives as $term) {
                $needle = ' '.$term;
                $bodyHits = min(self::BODY_HITS_CAP, substr_count($document->search_text, $needle));
                $best = max($best, (str_contains($title, $needle) ? self::WEIGHT_TITLE : 0)
                    + (str_contains($headings, $needle) ? self::WEIGHT_HEADINGS : 0)
                    + (str_contains($tags, $needle) ? self::WEIGHT_TAGS : 0)
                    + (str_contains($excerpt, $needle) ? self::WEIGHT_EXCERPT : 0)
                    + $bodyHits * self::WEIGHT_BODY_PER_HIT);
            }

            if ($best > 0) {
                $matched++;
                $score += $best;
            }
        }

        if ($matched === count($groups)) {
            $score += self::BONUS_ALL_TERMS;
        }

        $phrase = ' '.implode(' ', array_column($groups, 0));

        if (count($groups) > 1 && str_contains($title, $phrase)) {
            $score += self::BONUS_PHRASE_IN_TITLE;
        }

        return [$score, $matched];
    }
}

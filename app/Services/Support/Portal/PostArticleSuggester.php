<?php

namespace App\Services\Support\Portal;

use App\Models\Cms\PostTranslation;
use App\Site\Routing\SiteUrlGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Yayımlanmış blog/bilgi yazılarında arama yapan öneri kaynağı. Sorgu sözcüklere bölünür; başlıkta geçen sözcük
 * özette, özette geçen sözcük gövdede geçenden daha ağır sayılır. Yalnız istenen dildeki yayımlanmış içerik döner.
 */
class PostArticleSuggester implements ArticleSuggester
{
    /** Puanlanacak en çok aday sayısı (sorgu maliyetini sınırlar). */
    private const CANDIDATES = 40;

    private const MAX_TERMS = 6;

    private const MIN_TERM_LENGTH = 3;

    public function __construct(
        private readonly SiteUrlGenerator $urls,
        private readonly PortalConfig $config,
    ) {}

    public function suggest(string $query, string $locale): array
    {
        $terms = $this->terms($query);

        if ($terms === [] || mb_strlen(trim($query)) < $this->config->suggestionMinLength()) {
            return [];
        }

        [$relevance, $bindings] = $this->relevanceSql($terms);

        $candidates = PostTranslation::query()
            ->published()
            ->where('locale', $locale)
            ->whereHas('post')
            ->where(function ($builder) use ($terms): void {
                foreach ($terms as $term) {
                    $like = '%'.addcslashes($term, '%_\\').'%';
                    $builder->orWhere('title', 'like', $like)->orWhere('excerpt', 'like', $like)->orWhere('search_text', 'like', $like);
                }
            })
            ->with('post')
            // Sınır uygulanmadan önce en alakalı adaylar öne alınır; sırasız LIMIT iyi eşleşmeleri düşürebilirdi.
            ->orderByRaw($relevance.' DESC', $bindings)
            ->orderByDesc('id')
            ->limit(self::CANDIDATES)
            ->get();

        $top = $candidates
            ->map(fn (PostTranslation $translation): array => ['translation' => $translation, 'score' => $this->score($translation, $terms)])
            ->sortByDesc('score')
            ->take($this->config->suggestionLimit());

        // Gösterilecek yazıların adresleri tek sorguda hazırlanır (öneri başına ayrı sorgu yok).
        $this->urls->prime($top->map(fn (array $row): Model => $row['translation']->post));

        return array_values($top
            ->map(function (array $row) use ($locale): ?ArticleSuggestion {
                $translation = $row['translation'];
                $url = $this->urls->path($translation->post, $locale);

                return $url === null ? null : new ArticleSuggestion((int) $translation->post_id, $translation->title, $url, $translation->excerpt);
            })
            ->filter()
            ->all());
    }

    /** @return list<string> */
    private function terms(string $query): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', Str::lower($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_slice(array_values(array_unique(array_filter($words, fn (string $word): bool => mb_strlen($word) >= self::MIN_TERM_LENGTH))), 0, self::MAX_TERMS);
    }

    /**
     * `score()` ile aynı ağırlıkları (başlık 5, özet 3, gövde 1) SQL'de hesaplayan sıralama ifadesi.
     *
     * @param  list<string>  $terms
     * @return array{0: string, 1: list<string>}
     */
    private function relevanceSql(array $terms): array
    {
        $parts = [];
        $bindings = [];

        foreach ($terms as $term) {
            $like = '%'.addcslashes($term, '%_\\').'%';

            foreach (['title' => 5, 'excerpt' => 3, 'search_text' => 1] as $column => $weight) {
                $parts[] = "(CASE WHEN {$column} LIKE ? THEN {$weight} ELSE 0 END)";
                $bindings[] = $like;
            }
        }

        return [implode(' + ', $parts), $bindings];
    }

    /** @param  list<string>  $terms */
    private function score(PostTranslation $translation, array $terms): int
    {
        $title = Str::lower($translation->title);
        $excerpt = Str::lower((string) $translation->excerpt);
        $body = Str::lower((string) $translation->search_text);
        $score = 0;

        foreach ($terms as $term) {
            $score += (str_contains($title, $term) ? 5 : 0) + (str_contains($excerpt, $term) ? 3 : 0) + (str_contains($body, $term) ? 1 : 0);
        }

        return $score;
    }
}

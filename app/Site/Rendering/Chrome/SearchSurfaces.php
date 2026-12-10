<?php

namespace App\Site\Rendering\Chrome;

use App\Site\Routing\SiteUrlGenerator;

/**
 * Arama yüzeylerinin (Ctrl/Cmd+K paleti ve arama sayfasının boş durumu) ortak verisi. Öneri ve bağlantılar panelden gelen
 * üst bar menüsünden türetilir; görünümler yalnız hazır diziyi basar, süzme/tekilleştirme/sınır kuralı burada tek yerde durur.
 */
final class SearchSurfaces
{
    /** Paletin boş sorguda önerdiği en çok hedef sayısı. */
    private const SUGGESTION_LIMIT = 8;

    /** Arama sayfası boş durumunun en çok bağlantı sayısı. */
    private const EMPTY_LINK_LIMIT = 6;

    public function __construct(private readonly SiteUrlGenerator $urls) {}

    /**
     * Komut paletinin uç adresleri, en az karakter sınırı ve boş sorgudaki öneri hedefleri.
     *
     * @param  list<array<string, mixed>>  $headerItems  Üst bar menüsü ögeleri.
     * @return array{action: string, suggest: string, minChars: int, suggestions: list<array<string, mixed>>}
     */
    public function palette(array $headerItems, string $locale): array
    {
        return [
            'action' => $this->urls->route('site.search', $locale),
            'suggest' => $this->urls->route('site.search.suggest', $locale),
            'minChars' => (int) config('site.search.min_chars'),
            'suggestions' => $this->suggestions($headerItems),
        ];
    }

    /**
     * Arama sayfası boş durumunun bağlantıları: üst bar menüsünün ilk bağlantılı ögeleri.
     *
     * @param  list<array<string, mixed>>  $headerItems
     * @return list<array<string, mixed>>
     */
    public function emptyStateLinks(array $headerItems): array
    {
        return array_slice(array_values(array_filter($headerItems, fn (array $item): bool => filled($item['href'] ?? null))), 0, self::EMPTY_LINK_LIMIT);
    }

    /**
     * Önce kök ögeler, sonra alt bağlantılar (menünün eylem şeridi hariç); bağlantısı ya da adı olmayan ve dış bağlantılar elenir,
     * aynı adres bir kez önerilir.
     *
     * @param  list<array<string, mixed>>  $headerItems
     * @return list<array<string, mixed>>
     */
    private function suggestions(array $headerItems): array
    {
        $nested = [];

        foreach ($headerItems as $item) {
            array_push($nested, ...($item['children'] ?? []));

            foreach ($item['groups'] ?? [] as $group) {
                array_push($nested, ...$group['items']);
            }
        }

        $seen = [];
        $suggestions = [];

        foreach ([...$headerItems, ...$nested] as $item) {
            $href = $item['href'] ?? null;

            if (! filled($href) || ! filled($item['label'] ?? null) || ($item['external'] ?? false) || isset($seen[$href])) {
                continue;
            }

            $seen[$href] = true;
            $suggestions[] = $item;
        }

        return array_slice($suggestions, 0, self::SUGGESTION_LIMIT);
    }
}

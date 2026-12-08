<?php

namespace App\Site\Rendering\Chrome;

use App\Site\Routing\SiteUrlPolicy;

/**
 * Menü kökünün geçerli yolla eşleşmesi; üst bar ve alt sekme çubuğu aynı kuralı okur, böylece bir sayfada en çok BİR kök
 * etkindir. Basamaklar güçlüden zayıfa: kökün kendi adresi, bir alt bağlantısı, en uzun üst yol (ana sayfa yalnız tam
 * adresle). Eşit basamak ve uzunlukta daha dar (az alt bağlantılı) kök, o da eşitse menüde önce gelen kazanır.
 * Geniş menünün çağrı (alt şerit) bağlantıları gezinti dalı değildir ve eşleşmeye girmez.
 *
 * @phpstan-import-type Node from ChromeCatalog
 *
 * @phpstan-type Score array{0: int, 1: int, 2: int}
 */
final class MenuMatch
{
    public const SELF = 3;

    private const CHILD = 2;

    private const PREFIX = 1;

    public function __construct(private readonly SiteUrlPolicy $policy) {}

    /** Adresin yol kısmı (sorgu ve `#parça` olmadan) geçerli yola eşit mi? */
    public function isCurrent(?string $href, string $current): bool
    {
        return $href !== null && (string) strtok($href, '?#') === $current;
    }

    /**
     * Kökün gezinti dalındaki alt bağlantı adresleri (başlıklar ve çağrı bağlantıları hariç).
     *
     * @param  Node  $node
     * @return list<string>
     */
    public function branches(array $node): array
    {
        $links = array_filter($node['children'], fn (array $child): bool => $child['kind'] === 'link' && ! $child['cta'] && $child['href'] !== null);

        return array_column($links, 'href');
    }

    /**
     * @param  list<string>  $branches
     * @return Score|null Eşleşme yoksa null.
     */
    public function score(?string $href, array $branches, string $locale, string $current): ?array
    {
        $narrowness = -count($branches);

        if ($this->isCurrent($href, $current)) {
            return [self::SELF, strlen($current), $narrowness];
        }

        if (array_any($branches, fn (string $branch): bool => $this->isCurrent($branch, $current))) {
            return [self::CHILD, strlen($current), $narrowness];
        }

        $home = $this->policy->path($locale);
        $prefixes = [];

        foreach ($href === null ? $branches : [$href, ...$branches] as $candidate) {
            $path = (string) strtok($candidate, '?#');

            if ($path !== $home && str_ends_with($path, '/') && str_starts_with($current, $path)) {
                $prefixes[] = strlen($path);
            }
        }

        return $prefixes === [] ? null : [self::PREFIX, max($prefixes), $narrowness];
    }

    /**
     * En güçlü eşleşmenin anahtarı; hiçbiri eşleşmiyorsa null.
     *
     * @param  array<int, Score|null>  $scores
     */
    public function strongest(array $scores): ?int
    {
        $best = null;

        foreach ($scores as $index => $score) {
            if ($score !== null && ($best === null || $score > $scores[$best])) {
                $best = $index;
            }
        }

        return $best;
    }
}

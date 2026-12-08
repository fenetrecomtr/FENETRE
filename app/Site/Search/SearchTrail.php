<?php

namespace App\Site\Search;

use App\Models\Cms\SiteRoute;
use App\Site\Routing\SiteUrlPolicy;
use Illuminate\Database\Eloquent\Model;

/**
 * Sonuç satırının adres yerine gösterdiği yer izi: sonucun üst sayfalarının bu dilde yayımlı başlıkları
 * ("Hizmetler › Web"); sayfa içi bölüme giden sonuçta (SSS grubu) sayfanın kendisi de ize girer. Ham yol ya da slug
 * hiçbir zaman yazılmaz: anlamlı bir üst başlık yoksa iz yoktur.
 */
final class SearchTrail
{
    private const SEPARATOR = ' › ';

    /** @var array<string, string|null> `{dil}|{yol}` => başlık (istek içi bellek). */
    private array $titles = [];

    public function __construct(private readonly SiteUrlPolicy $policy) {}

    public function for(string $urlPath, string $locale): ?string
    {
        [$path, $fragment] = array_pad(explode('#', $urlPath, 2), 2, null);
        [, $relative] = $this->policy->split($path);
        $segments = $relative === '' ? [] : explode('/', trim($relative, '/'));
        $depth = $fragment === null ? count($segments) - 1 : count($segments);
        $trail = [];

        for ($length = 1; $length <= $depth; $length++) {
            $title = $this->title($locale, implode('/', array_slice($segments, 0, $length)));

            if ($title !== null) {
                $trail[] = $title;
            }
        }

        return $trail === [] ? null : implode(self::SEPARATOR, $trail);
    }

    private function title(string $locale, string $path): ?string
    {
        $key = $locale.'|'.$path;

        if (! array_key_exists($key, $this->titles)) {
            $route = SiteRoute::query()->with('routable')->where('locale', $locale)->where('path', $path)->where('is_current', true)->first();
            $this->titles[$key] = $route?->routable === null ? null : $this->name($route->routable, $locale);
        }

        return $this->titles[$key];
    }

    /** Dil satırı olan içerikte yayımdaki başlık; sınıflandırma kaydında o dildeki ad. */
    private function name(Model $content, string $locale): ?string
    {
        $name = method_exists($content, 'publishedTranslationFor')
            ? $content->publishedTranslationFor($locale)?->displayTitle()
            : (method_exists($content, 'getTranslation') ? $content->getTranslation('name', $locale, false) : null);

        return filled($name) ? (string) $name : null;
    }
}

<?php

namespace App\Site\Seo\Markdown;

use Illuminate\Http\Request;

/**
 * İçerik anlaşması: aynı HTML adresine `Accept: text/markdown` ile gelen istek Markdown ikizini alır (GEO/ajan istemcileri).
 * Yalnız `text/markdown` AÇIKÇA istenmişse ve `text/html`'den daha öncelikliyse (q değeri, eşitse sıra) Markdown seçilir;
 * joker karakterli (tüm türleri kabul eden) başlıklar (tarayıcılar, tarayıcı botları) her zaman HTML alır.
 */
final class MarkdownNegotiator
{
    public const MEDIA_TYPE = 'text/markdown';

    public function wants(Request $request): bool
    {
        $accept = (string) $request->headers->get('Accept', '');

        if (! str_contains(strtolower($accept), self::MEDIA_TYPE)) {
            return false;
        }

        $best = null;
        $bestQuality = -1.0;

        foreach (explode(',', $accept) as $entry) {
            [$type, $quality] = $this->parse($entry);

            if (($type === self::MEDIA_TYPE || $type === 'text/html') && $quality > $bestQuality) {
                [$best, $bestQuality] = [$type, $quality];
            }
        }

        return $best === self::MEDIA_TYPE && $bestQuality > 0;
    }

    /** @return array{0: string, 1: float} Küçük harfli ortam türü ve q değeri (varsayılan 1). */
    private function parse(string $entry): array
    {
        $parts = array_map('trim', explode(';', strtolower($entry)));
        $quality = 1.0;

        foreach (array_slice($parts, 1) as $parameter) {
            if (str_starts_with($parameter, 'q=')) {
                $quality = (float) substr($parameter, 2);
            }
        }

        return [$parts[0], $quality];
    }
}

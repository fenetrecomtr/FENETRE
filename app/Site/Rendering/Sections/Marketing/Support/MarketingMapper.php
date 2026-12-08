<?php

namespace App\Site\Rendering\Sections\Marketing\Support;

use App\Site\Rendering\Sections\SectionMapper;
use App\Site\Rendering\SiteContext;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * Pazarlama blok eşleyicilerinin ortak tabanı. Her eşleyici yalnız iki iş yapar: blok verisinden görünüm
 * verisi (`viewData`) üretmek ve hangi görünümün çizileceğini söylemek (`view`). Görünüm, sayfadaki sırasına göre
 * eşleyiciye verilen `index` ile kimlik üretir; aynı türden iki blok aynı `id` değerini taşımaz.
 *
 * Görünür metin yalnız blok verisinden gelir; sabit metin gerekirse lang dosyalarındaki `site_sections_marketing` anahtarları kullanılır.
 * Ortak alanlar (anchor, spacing, background, görünürlük) `BlockRenderer` tarafından uygulanır, burada işlenmez.
 */
abstract class MarketingMapper implements SectionMapper
{
    /** Görünümlerin bulunduğu dizin (`resources/views/site/sections/marketing`). */
    private const VIEW_NAMESPACE = 'site.sections.marketing.';

    /** Bu eşleyicinin görünüm adı (dizine göre, uzantısız): örn. `hero`. */
    abstract protected function view(): string;

    /**
     * Görünüme verilecek değişkenler; çizilecek içerik yoksa (zorunlu alan boş) null: bölüm basılmaz.
     *
     * @param  array<string, mixed>  $data  Blok verisi.
     * @param  int  $index  Bu türün sayfadaki sırası (0'dan; çift/tek yerleşim değişimi için).
     * @return array<string, mixed>|null
     */
    abstract protected function viewData(array $data, SiteContext $context, int $index): ?array;

    public function render(array $data, SiteContext $context): Htmlable|string
    {
        $index = SectionRhythm::next($context, $this->key());
        $variables = $this->viewData($data, $context, $index);

        if ($variables === null) {
            return '';
        }

        $variables['uid'] = 'ms-'.str_replace('_', '-', $this->key()).'-'.$index;

        return new HtmlString(view(self::VIEW_NAMESPACE.$this->view(), $variables)->render());
    }

    /**
     * Alanı kırpılmış metin olarak okur; olmayan ya da dizi/nesne olan değer boş metindir.
     *
     * @param  array<string, mixed>  $data
     */
    protected function text(array $data, string $field): string
    {
        $value = $data[$field] ?? null;

        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * Alt alan listesini (repeater) satır dizisi olarak okur; dizi olmayan satırlar atılır.
     *
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    protected function rows(array $data, string $field): array
    {
        $rows = $data[$field] ?? null;

        return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
    }

    /**
     * Kısa metin listesini (string list) okur; boş ve metin olmayan ögeler atılır.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    protected function lines(array $data, string $field): array
    {
        $lines = array_map(
            static fn (mixed $line): string => is_scalar($line) ? trim((string) $line) : '',
            is_array($data[$field] ?? null) ? $data[$field] : [],
        );

        return array_values(array_filter($lines, static fn (string $line): bool => $line !== ''));
    }

    /** Sabit metin gerektiğinde: içeriğin diliyle çevrilmiş `site_sections_marketing` anahtarı. */
    protected function line(string $key, SiteContext $context): string
    {
        return __('site_sections_marketing.'.$key, [], $context->locale);
    }

    /**
     * Blok `icon` alanındaki Heroicons adını (`heroicon-o-bolt`) tasarım sisteminin kısa adına (`bolt`) çevirir.
     * Kütüphanede olmayan ad null döner; çizilemeyen ikon sayfayı bozmaz.
     */
    protected function icon(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^heroicon-[a-z]-([a-z0-9-]+)$/', $value, $match) !== 1) {
            return null;
        }

        try {
            svg('heroicon-o-'.$match[1]);
        } catch (Throwable) {
            return null;
        }

        return $match[1];
    }
}

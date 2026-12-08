<?php

namespace App\Site\Rendering\Sections\Content\Support;

use App\Site\Rendering\Sections\SectionMapper;
use App\Site\Rendering\SiteContext;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * İçerik blokları (metin, görsel, tablo, SSS, indirme, künye) eşleyicilerinin ortak tabanı. Her eşleyici blok
 * verisinden görünüm verisi üretir (`viewData`) ve hangi görünümün çizileceğini söyler (`view`); çizilecek içerik
 * yoksa `null` döner ve bölüm basılmaz. Ortak alanlar (anchor, spacing, background, görünürlük) `BlockRenderer`'dadır.
 */
abstract class ContentMapper implements SectionMapper
{
    /** Görünümlerin dizini (`resources/views/site/sections/content`). */
    private const VIEW_NAMESPACE = 'site.sections.content.';

    /** Görünüm adı (uzantısız), örn. `rich-text`. */
    abstract protected function view(): string;

    /**
     * @param  array<string, mixed>  $data  Blok verisi.
     * @return array<string, mixed>|null
     */
    abstract protected function viewData(array $data, SiteContext $context): ?array;

    public function render(array $data, SiteContext $context): Htmlable|string
    {
        $variables = $this->viewData($data, $context);

        if ($variables === null) {
            return '';
        }

        return new HtmlString(view(self::VIEW_NAMESPACE.$this->view(), [
            ...$variables,
            'locale' => $context->locale,
        ])->render());
    }

    /**
     * Alanı kırpılmış metin olarak okur; olmayan ya da dizi olan değer boş metindir.
     *
     * @param  array<string, mixed>  $data
     */
    protected function text(array $data, string $field): string
    {
        $value = $data[$field] ?? null;

        return is_scalar($value) ? trim((string) $value) : '';
    }
}

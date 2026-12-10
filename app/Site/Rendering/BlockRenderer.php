<?php

namespace App\Site\Rendering;

use App\Site\Blocks\BlockWindow;
use App\Site\Rendering\Sections\SectionMapperRegistry;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * Bir sayfanın blok listesini sırayla HTML'e çevirir. Bloğun kendi görünümü section eşleyicisindedir
 * (`Sections/**`); ortak alanlar BURADA, tek yerde uygulanır:
 *
 *  - `anchor`            -> sarmalayıcının `id` değeri (sayfa içi bağ hedefi)
 *  - `spacing`           -> `sm | md | lg` dikey boşluk (`data-spacing`)
 *  - `background`        -> `default | muted | brand | dark` zemin (`data-tone`); koyu zemin yoktur, `dark` vurgu tonuna eşlenir
 *  - `visible_from/until` -> görünürlük penceresi (`BlockWindow`; önizlemede pencere yok sayılır, editör her şeyi görür)
 *
 * Eşleyicisi olmayan blok sessizce atlanır; yalnız hata ayıklama açıkken günlüğe yazılır.
 */
final class BlockRenderer
{
    /** Zemin değeri -> tasarım tonu (`dark` eşlenir: koyu zemin kullanılmaz). */
    private const TONES = ['default' => 'default', 'muted' => 'muted', 'brand' => 'brand', 'dark' => 'brand'];

    private const SPACINGS = ['sm', 'md', 'lg'];

    public function __construct(
        private readonly SectionMapperRegistry $mappers,
        private readonly BlockWindow $window,
    ) {}

    /**
     * Görünen blok akışının ilk bloğu çizilebilen bir `hero` mu? Öyleyse sayfanın tek H1'ini o üretir; değilse sayfa
     * başlığı basılır. Kural tek yerdedir: sayfa, blog dizini ve katalog işleyicileri bunu çağırır.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     */
    public function startsWithEntry(array $blocks): bool
    {
        return ($blocks[0]['type'] ?? null) === 'hero' && $this->canRender('hero');
    }

    /** Bu blok türünü basacak eşleyici var mı? (Sayfa başlığı kararı için: giriş bloğu çizilemiyorsa sayfa başlığı gerekir.) */
    public function canRender(string $type): bool
    {
        return $this->mappers->get($type) !== null;
    }

    /**
     * @param  array<int|string, mixed>  $blocks  Filament Builder biçimi: `[['type' => ..., 'data' => [...]], ...]`.
     */
    public function render(array $blocks, SiteContext $context): HtmlString
    {
        $html = '';

        foreach ($this->window->forContext($blocks, $context) as $block) {
            $type = (string) ($block['type'] ?? '');
            $data = (array) ($block['data'] ?? []);
            $mapper = $this->mappers->get($type);

            if ($mapper === null) {
                $this->skipped($type);

                continue;
            }

            $output = $mapper->render($data, $context);
            $output = $output instanceof Htmlable ? $output->toHtml() : $output;

            if (trim($output) !== '') {
                $html .= $this->wrap($output, $data);
            }
        }

        return new HtmlString($html);
    }

    /** @param  array<string, mixed>  $data */
    private function wrap(string $output, array $data): string
    {
        $spacing = in_array($data['spacing'] ?? null, self::SPACINGS, true) ? $data['spacing'] : 'md';
        $tone = self::TONES[$data['background'] ?? 'default'] ?? 'default';
        $anchor = filled($data['anchor'] ?? null) ? (string) $data['anchor'] : null;

        return trim(view('site.sections.block', ['anchor' => $anchor, 'spacing' => $spacing, 'tone' => $tone, 'output' => $output])->render())."\n";
    }

    private function skipped(string $type): void
    {
        if (config('app.debug')) {
            logger()->debug('Blok atlandı: bu tür için section eşleyicisi yok.', ['type' => $type]);
        }
    }
}

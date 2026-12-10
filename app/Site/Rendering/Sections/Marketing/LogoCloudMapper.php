<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Site\Rendering\Sections\Marketing\Support\BlockMedia;
use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SiteLinks;

/**
 * `logo_cloud` bloğu -> `logo-wall-marquee` (kayan şerit ya da `layout = grid` ile çizgili hücre ızgarası). Logo yüksekliği tasarım sisteminde sabittir; genişlik, kütüphanedeki
 * boyut oranından hesaplanıp `width` olarak yazılır (yerleşim kayması olmaz). Görseli çözülemeyen logo, adıyla
 * yazı işareti olarak çizilir. On ve üzeri logoda şerit iki satıra bölünür.
 */
final class LogoCloudMapper extends MarketingMapper
{
    /** Tasarım sistemindeki logo yüksekliği (piksel; `logo-wall-marquee` görünümündeki `height` ile aynı). */
    private const LOGO_HEIGHT = 24;

    /** Bu sayıdan itibaren şerit iki satır olur. */
    private const TWO_ROWS_FROM = 10;

    public function __construct(
        private readonly BlockMedia $media,
        private readonly SiteLinks $links,
    ) {}

    public function key(): string
    {
        return 'logo_cloud';
    }

    protected function view(): string
    {
        return 'logo-cloud';
    }

    protected function viewData(array $data, SiteContext $context, int $index): ?array
    {
        $rows = array_filter($this->rows($data, 'logos'), fn (array $row): bool => $this->text($row, 'name') !== '');

        if ($rows === []) {
            return null;
        }

        $images = $this->media->many(array_column($rows, 'media'), $context->locale);
        $items = [];

        foreach ($rows as $row) {
            $image = $images[(int) ($row['media'] ?? 0)] ?? null;
            $name = $this->text($row, 'name');

            $items[] = [
                'name' => $name,
                'src' => $image['src'] ?? null,
                'alt' => $name,
                'href' => $this->links->href($this->text($row, 'url') ?: null, $context->locale),
                'width' => $this->width($image),
            ];
        }

        return [
            'heading' => $this->text($data, 'title') ?: $this->line('logos_heading', $context),
            'items' => $items,
            'rows' => count($items) >= self::TWO_ROWS_FROM ? 2 : 1,
            'grid' => $this->text($data, 'layout') === 'grid',
        ];
    }

    /**
     * Sabit yüksekliğe göre logo genişliği; boyut bilinmiyorsa null (tarayıcı doğal oranı kullanır).
     *
     * @param  array{src: string, alt: string, width: ?int, height: ?int}|null  $image
     */
    private function width(?array $image): ?int
    {
        if ($image === null || $image['width'] === null || $image['height'] === null) {
            return null;
        }

        return (int) round(self::LOGO_HEIGHT * $image['width'] / $image['height']);
    }
}

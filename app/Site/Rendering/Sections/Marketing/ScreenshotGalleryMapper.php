<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Enums\Cms\ScreenshotArea;
use App\Models\Cms\Screenshot;
use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;
use Illuminate\Support\Collection;

/**
 * `screenshot_gallery` bloğu: çerçeveli ekran serisi (tasarım sisteminde yeni kompozisyon, `ui-section-screenshot-gallery`),
 * JS'siz yatay kaydırmalı.
 *
 * Seçim: `screenshot_ids` doluysa yalnız o kayıtlar, editörün sırasıyla; boşsa `area` alanındaki (boşsa tüm alanlardaki)
 * etkin kayıtlar sıra numarasına göre. Görseli olmayan kayıt atılır. Yazı ve alternatif metin YALNIZ içerik dilinden gelir
 * (başka dile geri düşülmez): altyazı yoksa basılmaz, alternatif metin yoksa dilin genel metni yazılır.
 */
final class ScreenshotGalleryMapper extends MarketingMapper
{
    /** Alan seçimiyle en çok kaç görüntü gösterilir (blok şemasındaki kimlik listesi sınırıyla aynı). */
    private const LIMIT = 24;

    public function key(): string
    {
        return 'screenshot_gallery';
    }

    protected function view(): string
    {
        return 'screenshot-gallery';
    }

    protected function viewData(array $data, SiteContext $context, int $index): ?array
    {
        $items = [];

        foreach ($this->screenshots($data) as $screenshot) {
            $media = $screenshot->getFirstMedia(Screenshot::MEDIA_COLLECTION);

            if ($media === null || ! str_starts_with((string) $media->mime_type, 'image/')) {
                continue;
            }

            $width = $media->getCustomProperty('width');
            $height = $media->getCustomProperty('height');
            $caption = trim((string) $screenshot->getTranslation('caption', $context->locale, false));

            $items[] = [
                'src' => $media->getUrl(),
                'alt' => trim((string) $screenshot->getTranslation('alt', $context->locale, false)) ?: ($caption !== '' ? $caption : $this->line('screenshot_alt', $context)),
                'caption' => $caption,
                'width' => is_numeric($width) && $width > 0 ? (int) $width : null,
                'height' => is_numeric($height) && $height > 0 ? (int) $height : null,
            ];
        }

        if ($items === []) {
            return null;
        }

        return [
            'heading' => $this->text($data, 'title') ?: $this->line('screenshots_heading', $context),
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, Screenshot>
     */
    private function screenshots(array $data): Collection
    {
        $ids = array_values(array_filter(array_map(intval(...), array_filter((array) ($data['screenshot_ids'] ?? []), 'is_numeric'))));
        $query = Screenshot::query()->with('media')->where('is_active', true);

        if ($ids !== []) {
            // Editörün sırası korunur.
            return $query->whereIn('id', $ids)->get()->sortBy(fn (Screenshot $screenshot): int => (int) array_search($screenshot->getKey(), $ids, true))->values();
        }

        $area = ScreenshotArea::tryFrom($this->text($data, 'area'));

        return $query
            ->when($area !== null, fn ($builder) => $builder->where('area', $area))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get();
    }
}

<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SiteLinks;

/**
 * `feature_grid` bloğu -> `feature-bento`.
 *
 * Yerleşim, bloğun `columns` seçeneğinden ve sayfadaki sırasından türer; böylece art arda iki özellik ızgarası aynı
 * görünmez:
 *  - `2` sütun: her hücre iki birim genişlikte (satırda iki kart).
 *  - `3` sütun: bir "öncü" hücre vurgu tonlu olur, kalanlar tek birimdir; çift sıradaki blokta öncü ilk hücre, tek sıradaki
 *    blokta son hücredir. Öncü hücre yalnız dolduracak içeriği (madde listesi ya da öne çıkan değer) varsa 2x2, yoksa geniştir;
 *    böylece büyük ve boş bir vurgu bloğu oluşmaz.
 *  - `4` sütun: tüm hücreler tek birimdir; tek sıradaki blokta ilk hücre vurgu tonlu olur.
 */
final class FeatureGridMapper extends MarketingMapper
{
    public function __construct(private readonly SiteLinks $links) {}

    public function key(): string
    {
        return 'feature_grid';
    }

    protected function view(): string
    {
        return 'feature-grid';
    }

    protected function viewData(array $data, SiteContext $context, int $index): ?array
    {
        $items = [];

        foreach ($this->rows($data, 'items') as $row) {
            $title = $this->text($row, 'title');

            if ($title === '') {
                continue;
            }

            $stat = $this->text($row, 'stat');

            $items[] = [
                'title' => $title,
                'description' => $this->text($row, 'text'),
                'icon' => $this->icon($row['icon'] ?? null),
                'href' => $this->links->href($this->text($row, 'url') ?: null, $context->locale),
                'points' => $this->lines($row, 'points'),
                'stat' => $stat,
                // Değeri olmayan açıklama tek başına basılmaz.
                'stat_label' => $stat === '' ? '' : $this->text($row, 'stat_label'),
            ];
        }

        if ($items === []) {
            return null;
        }

        return [
            'heading' => $this->text($data, 'title') ?: $this->line('features_heading', $context),
            'description' => $this->text($data, 'intro'),
            'items' => $this->layout($items, (string) ($data['columns'] ?? '3'), $index),
        ];
    }

    /**
     * Hücrelere kaplama (`span`) ve ton (`tone`) ekler.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function layout(array $items, string $columns, int $index): array
    {
        $count = count($items);
        $lead = $index % 2 === 0 ? 0 : $count - 1;

        return array_map(function (array $item, int $position) use ($columns, $count, $lead, $index): array {
            $span = 'base';
            $tone = 'default';

            if ($columns === '2') {
                $span = 'wide';
            } elseif ($columns === '4') {
                $tone = $position === 0 && $index % 2 === 1 ? 'brand' : 'default';
            } elseif ($position === $lead) {
                // İçeriksiz ya da iki hücrelik ızgarada 2x2 öncü hücre boş alan bırakır; yalnız geniş yapılır.
                $filled = ($item['points'] ?? []) !== [] || ($item['stat'] ?? '') !== '';
                $span = $count >= 3 && $filled ? 'hero' : 'wide';
                $tone = 'brand';
            }

            return [...$item, 'span' => $span, 'tone' => $tone];
        }, $items, array_keys($items));
    }
}

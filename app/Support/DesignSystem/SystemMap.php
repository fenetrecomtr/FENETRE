<?php

namespace App\Support\DesignSystem;

/**
 * `x-ui.system-map` için yerleşim, yol ve simge hesabı. Bileşen yalnız işaretleme yazar; düğüm konumları, bağlantı eğrileri,
 * parçacık zamanlaması ve simge çizimleri burada hesaplanır. Çizim 1000x520 birimlik bir alandadır (görünümde ölçeklenir).
 *
 * Kompozisyon: ortada merkez, üstte ve altta ikişer sıra, solda ve sağda birer sütun. Tüm düğümler merkeze akar
 * (soldakiler soldan sağa, sağdakiler sağdan sola; yol yönü parçacığın yönüdür).
 */
final class SystemMap
{
    public const WIDTH = 1000;

    public const HEIGHT = 520;

    /** Kenar sırası; çizim ve ekran okuyucu listesi aynı sırayı izler. */
    public const SIDES = ['top', 'start', 'end', 'bottom'];

    /** Bir kenardaki en çok düğüm; fazlası atılır. */
    public const MAX_NODES_PER_SIDE = 5;

    public const CORE_LABEL_LIMIT = 16;

    public const LABEL_LIMIT = 16;

    public const CAPTION_LIMIT = 20;

    public const GROUP_LABEL_LIMIT = 32;

    /** Merkez ve düğüm yarıçapları. */
    public const CORE_RADIUS = 58;

    public const NODE_RADIUS = 24;

    private const CENTER = [500, 259];

    private const TOP_Y = 118;

    private const BOTTOM_Y = 400;

    private const START_X = 164;

    private const END_X = 836;

    /** Yan sütunların yol birleşim noktası, merkezden uzaklık (omurga başlangıcı). */
    private const JOIN = 248;

    /** Parçacık döngüsü (saniye) ve yol başına parçacık sayısı. */
    private const CYCLE_SECONDS = 4.2;

    private const PARTICLES = 2;

    /**
     * Simge anahtarı => Heroicons (outline) adı. Simge tek set olan Heroicons'tan gelir (Blade Icons); renk ve kalınlık CSS'ten
     * (`.ui-sm-icon`) gelir. Anahtarlar sayfa/blok verisinde saklandığı için kararlıdır; yalnız karşılık gelen ad değişebilir.
     */
    public const ICONS = [
        'layers' => 'square-3-stack-3d',
        'share' => 'share',
        'image' => 'photo',
        'user' => 'user',
        'users' => 'users',
        'monitor' => 'computer-desktop',
        'building' => 'building-office',
        'branch' => 'square-2-stack',
        'truck' => 'truck',
        'globe' => 'globe-alt',
        'cart' => 'shopping-cart',
        'login' => 'arrow-right-end-on-rectangle',
        'sparkles' => 'sparkles',
        'chart' => 'chart-bar',
        'document' => 'document-text',
        'server' => 'server',
        'shield' => 'shield-check',
        'mail' => 'envelope',
        'chat' => 'chat-bubble-left',
        'box' => 'archive-box',
        'wallet' => 'wallet',
        'receipt' => 'receipt-percent',
        'wrench' => 'wrench',
        'cube' => 'cube',
    ];

    /** Simgenin SVG iç işaretlemesi (`<g>` içine basılır); bilinmeyen anahtar `cube` olur. */
    public static function iconMarkup(string $icon): string
    {
        $markup = svg('heroicon-o-'.(self::ICONS[$icon] ?? self::ICONS['cube']))->contents();

        // Blade Icons sürümüne göre `contents()` dış `<svg>` kabuğunu da döndürebilir; kabuk boyutsuz iç içe SVG olup tüm haritayı
        // kaplayacağından yalnız iç yollar alınır.
        return (string) preg_replace('~^\s*<svg\b[^>]*>|</svg>\s*$~', '', $markup);
    }

    /**
     * Kenarları temizler: düğüm etiketi zorunludur (etiketsiz düğüm atılır), uzunluklar sınırlanır, bilinmeyen kenar ve simge elenir.
     *
     * @param  array<int, array<string, mixed>>  $nodes  Her biri: side (top | start | end | bottom), label (zorunlu), caption, icon (`ICONS` anahtarı)
     * @param  array<string, string>  $labels  Kenar başlıkları: top, start, end, bottom
     * @return array<string, array{label: string, nodes: list<array{label: string, caption: string, icon: string}>}>
     */
    public static function sides(array $nodes, array $labels = []): array
    {
        $sides = [];

        foreach (self::SIDES as $side) {
            $sides[$side] = ['label' => self::fit(trim((string) ($labels[$side] ?? '')), self::GROUP_LABEL_LIMIT), 'nodes' => []];
        }

        foreach ($nodes as $node) {
            $side = (string) ($node['side'] ?? '');
            $label = trim((string) ($node['label'] ?? ''));

            if ($label === '' || ! isset($sides[$side]) || count($sides[$side]['nodes']) >= self::MAX_NODES_PER_SIDE) {
                continue;
            }

            $icon = (string) ($node['icon'] ?? '');

            $sides[$side]['nodes'][] = [
                'label' => self::fit($label, self::LABEL_LIMIT),
                'caption' => self::fit(trim((string) ($node['caption'] ?? '')), self::CAPTION_LIMIT),
                'icon' => array_key_exists($icon, self::ICONS) ? $icon : 'cube',
            ];
        }

        return $sides;
    }

    /** Metni en çok `$limit` karaktere (sonundaki üç nokta dahil) kısaltır. */
    private static function fit(string $text, int $limit): string
    {
        return mb_strimwidth($text, 0, $limit, '…');
    }

    public static function coreLabel(string $label): string
    {
        return self::fit(trim($label), self::CORE_LABEL_LIMIT);
    }

    /**
     * Merkez etiketini en çok iki satıra böler (sözcük sınırından); tek sözcük tek satır kalır.
     *
     * @return list<string>
     */
    public static function coreLines(string $label): array
    {
        $words = preg_split('/\s+/u', self::coreLabel($label), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($words) < 2) {
            return $words;
        }

        $best = 1;
        $gap = PHP_INT_MAX;

        for ($cut = 1; $cut < count($words); $cut++) {
            $difference = abs(mb_strlen(implode(' ', array_slice($words, 0, $cut))) - mb_strlen(implode(' ', array_slice($words, $cut))));

            if ($difference < $gap) {
                [$best, $gap] = [$cut, $difference];
            }
        }

        return [implode(' ', array_slice($words, 0, $best)), implode(' ', array_slice($words, $best))];
    }

    /** @return array{x: int, y: int, radius: int} */
    public static function core(): array
    {
        return ['x' => self::CENTER[0], 'y' => self::CENTER[1], 'radius' => self::CORE_RADIUS];
    }

    /**
     * Düğümleri yerleştirir: konum, etiket yeri, merkeze giden yol ve parçacık zamanları. Yol sırası çizim sırasıdır.
     *
     * @param  array<string, array{label: string, nodes: list<array{label: string, caption: string, icon: string}>}>  $sides  `sides()` çıktısı
     * @return array{nodes: list<array<string, mixed>>, groups: list<array{side: string, label: string, x: float, y: float}>, particles: list<array<string, mixed>>, capsules: list<array<string, float>>, spine: array{start: float, end: float, y: int}}
     */
    public static function layout(array $sides): array
    {
        [$cx, $cy] = self::CENTER;
        $nodes = [];
        $groups = [];
        $particles = [];
        $index = 0;

        foreach (self::SIDES as $side) {
            $count = count($sides[$side]['nodes']);

            if ($count === 0) {
                continue;
            }

            $positions = self::positions($side, $count);

            foreach ($sides[$side]['nodes'] as $position => $node) {
                [$x, $y] = $positions[$position];
                $path = self::path($side, $x, $y);
                $placed = $node + [
                    'side' => $side,
                    'x' => $x,
                    'y' => $y,
                    'path' => $path,
                    'text' => self::textBox($side, $x, $y),
                    'delay' => round(-0.42 * $index, 2),
                ];
                $nodes[] = $placed;

                foreach (range(0, self::PARTICLES - 1) as $copy) {
                    $particles[] = [
                        'path' => $path,
                        'begin' => round(-0.42 * $index - $copy * (self::CYCLE_SECONDS / self::PARTICLES), 2),
                    ];
                }

                $index++;
            }

            $groups[] = ['side' => $side, 'label' => $sides[$side]['label']] + self::groupAnchor($side, $positions);
        }

        return [
            'nodes' => $nodes,
            'groups' => array_values(array_filter($groups, static fn (array $group): bool => $group['label'] !== '')),
            'particles' => $particles,
            'capsules' => self::capsules(),
            'spine' => ['start' => $cx - self::JOIN, 'end' => $cx + self::JOIN, 'y' => $cy],
        ];
    }

    /** Döngü süresi (saniye): parçacıklar bu sürede bir turu tamamlar. */
    public static function cycle(): float
    {
        return self::CYCLE_SECONDS;
    }

    /**
     * Kenardaki düğüm merkezleri: üst/alt sıralar yatayda, yan sütunlar dikeyde eşit aralıklıdır ve merkeze göre ortalanır.
     *
     * @return list<array{0: float|int, 1: float|int}>
     */
    private static function positions(string $side, int $count): array
    {
        [$cx, $cy] = self::CENTER;
        $positions = [];

        foreach (range(0, $count - 1) as $index) {
            $offset = ($index - ($count - 1) / 2);

            $positions[] = match ($side) {
                'top' => [$cx + $offset * self::rowStep($count), self::TOP_Y],
                'bottom' => [$cx + $offset * self::rowStep($count), self::BOTTOM_Y],
                'start' => [self::START_X, $cy + $offset * self::columnStep($count)],
                default => [self::END_X, $cy + $offset * self::columnStep($count)],
            };
        }

        return $positions;
    }

    /** Üst/alt sıralarda düğüm aralığı: az düğümde ferah, çok düğümde sıkışmadan merkeze toplanır. */
    private static function rowStep(int $count): float
    {
        return min(124.0, 480 / max(1, $count - 1 ?: 1));
    }

    private static function columnStep(int $count): float
    {
        return min(84.0, 260 / max(1, $count - 1 ?: 1));
    }

    /**
     * Düğümden merkeze uzanan eğri (sağ kenarda sağdan sola, solda soldan sağa). Üst/alt: düşey çıkıp merkeze iner; yanlar: düğümden omurga başlangıcına
     * kavis çizip omurgayla merkeze düz gider.
     */
    private static function path(string $side, float $x, float $y): string
    {
        [$cx, $cy] = self::CENTER;
        $r = self::NODE_RADIUS;

        return match ($side) {
            'top' => sprintf('M%s %s C%s %s,%s %s,%s %s', self::n($x), self::n($y + $r), self::n($x), self::n($y + $r + 66), self::n($cx), self::n($cy - 120), self::n($cx), self::n($cy)),
            'bottom' => sprintf('M%s %s C%s %s,%s %s,%s %s', self::n($x), self::n($y - $r), self::n($x), self::n($y - $r - 66), self::n($cx), self::n($cy + 120), self::n($cx), self::n($cy)),
            'start' => sprintf('M%s %s C%s %s,%s %s,%s %s L%s %s', self::n($x + $r), self::n($y), self::n($x + $r + 40), self::n($y), self::n($cx - self::JOIN - 40), self::n($cy), self::n($cx - self::JOIN), self::n($cy), self::n($cx), self::n($cy)),
            default => sprintf('M%s %s C%s %s,%s %s,%s %s L%s %s', self::n($x - $r), self::n($y), self::n($x - $r - 40), self::n($y), self::n($cx + self::JOIN + 40), self::n($cy), self::n($cx + self::JOIN), self::n($cy), self::n($cx), self::n($cy)),
        };
    }

    /**
     * Etiket bloğunun çıpası: üstte düğümün üstü, altta altı, solda soluna sağa yaslı, sağda sağına sola yaslı.
     *
     * @return array{x: float, y: float, anchor: string}
     */
    private static function textBox(string $side, float $x, float $y): array
    {
        $gap = self::NODE_RADIUS + 14;

        return match ($side) {
            'top' => ['x' => $x, 'y' => $y - $gap - 14, 'anchor' => 'middle'],
            'bottom' => ['x' => $x, 'y' => $y + $gap + 14, 'anchor' => 'middle'],
            'start' => ['x' => $x - $gap, 'y' => $y - 4, 'anchor' => 'end'],
            default => ['x' => $x + $gap, 'y' => $y - 4, 'anchor' => 'start'],
        };
    }

    /**
     * Kenar başlığı: sıranın dışında, çizimin en uç şeridinde ya da sütunun üstünde durur.
     *
     * @param  list<array{0: float|int, 1: float|int}>  $positions
     * @return array{x: float, y: float}
     */
    private static function groupAnchor(string $side, array $positions): array
    {
        [$cx] = self::CENTER;

        return match ($side) {
            'top' => ['x' => (float) $cx, 'y' => 24.0],
            'bottom' => ['x' => (float) $cx, 'y' => (float) (self::HEIGHT - 12)],
            'start' => ['x' => (float) self::START_X, 'y' => $positions[0][1] - 58],
            default => ['x' => (float) self::END_X, 'y' => $positions[0][1] - 58],
        };
    }

    /**
     * Omurga üstündeki kapsül işaretleri: merkeze yaklaştıkça solan iki dörtlü; süs.
     *
     * @return list<array{x: float, opacity: float}>
     */
    private static function capsules(): array
    {
        [$cx] = self::CENTER;
        $capsules = [];

        foreach ([0, 1, 2, 3] as $step) {
            $distance = self::CORE_RADIUS + 34 + $step * 38;
            $opacity = round(1 - $step * 0.22, 2);
            $capsules[] = ['x' => (float) ($cx - $distance), 'opacity' => $opacity];
            $capsules[] = ['x' => (float) ($cx + $distance), 'opacity' => $opacity];
        }

        return $capsules;
    }

    private static function n(float|int $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.') ?: '0';
    }
}

<?php

namespace App\Support\DesignSystem;

use Illuminate\Support\Str;

/**
 * `x-ui.iso-scene` için izometrik geometri ve zamanlama hesabı. Bileşen yalnız işaretleme yazar; nokta dizileri, düğüm
 * yerleşimi ve animasyon anahtar zamanları burada hesaplanır. Çizim 500x316 birimlik bir alandadır (görünümde ölçeklenir).
 *
 * Bir kutu, üst yüzünün merkezi ve yarım genişliğiyle tanımlanır; yüz eğimi 30 derecedir (yükseklik = genişlik x tan 30).
 * Döngü her düğüm için eşit bir dilim ayırır: paket çekirdekten düğüme gider, düğüm yanar, o düğümün alt yazısı görünür.
 */
final class IsoScene
{
    /** En çok düğüm sayısı; fazlası atılır. */
    public const MAX_NODES = 3;

    /** Etiket uzunluğu sınırı (yüz üzerine sığması için karakter). */
    public const CORE_LABEL_LIMIT = 9;

    public const NODE_LABEL_LIMIT = 14;

    public const CAPTION_LIMIT = 48;

    /** Her düğüm diliminin süresi (saniye); toplam döngü = dilim x düğüm sayısı. */
    private const SLICE_SECONDS = 4;

    /** Düğüm sayısına göre üst yüz merkezleri. */
    private const ANCHORS = [
        1 => [[400, 232]],
        2 => [[104, 232], [396, 232]],
        3 => [[96, 222], [404, 222], [250, 254]],
    ];

    /** Merkez-düğüm düzeni (`hub`): çizim alanı yüksekliği. */
    public const HUB_HEIGHT = 316;

    /** Akış düzeni (`flow`): çizim alanı yüksekliği ve karo ölçüleri; karolar iz eksenleri boyunca V biçiminde dizilir. */
    public const FLOW_HEIGHT = 232;

    private const FLOW_WIDTH = 44;

    private const FLOW_THICKNESS = 8;

    /** Akış düzeninde karo üst yüz merkezleri (düğüm sayısına göre); yollar izometrik eksenlere paraleldir. */
    private const FLOW_ANCHORS = [
        1 => [[250, 120]],
        2 => [[160, 82], [340, 186]],
        3 => [[110, 82], [250, 163], [390, 82]],
    ];

    /**
     * Karo üstüne çizilen simgeler: -16..16 yerel kareye çizilir ve karonun üst yüzüne yatırılır. Yalnız bu sınıfın
     * kendi, betiksiz işaretlemesidir; renk ve çizgi kalınlığı CSS'ten (`.ui-iso-icon`) gelir.
     */
    public const ICONS = [
        'mail' => '<rect x="-16" y="-11" width="32" height="22" rx="2"/><polyline points="-16,-11 0,3 16,-11"/>',
        'chat' => '<rect x="-16" y="-13" width="32" height="21" rx="3"/><polyline points="-8,8 -8,15 0,8"/><line x1="-9" y1="-6" x2="9" y2="-6"/><line x1="-9" y1="0" x2="3" y2="0"/>',
        'calendar' => '<rect x="-15" y="-12" width="30" height="27" rx="2"/><line x1="-15" y1="-4" x2="15" y2="-4"/><line x1="-7" y1="-16" x2="-7" y2="-9"/><line x1="7" y1="-16" x2="7" y2="-9"/><polyline points="-6,5 -1,10 8,1"/>',
        'phone' => '<rect x="-9" y="-16" width="18" height="32" rx="3"/><line x1="-3" y1="10" x2="3" y2="10"/>',
        'pin' => '<path d="M0 16 C-9 5 -12 -1 -12 -7 A12 12 0 0 1 12 -7 C12 -1 9 5 0 16 Z"/><circle cx="0" cy="-7" r="4"/>',
        'clock' => '<circle cx="0" cy="0" r="15"/><polyline points="0,-8 0,0 7,4"/>',
        'check' => '<circle cx="0" cy="0" r="15"/><polyline points="-7,0 -2,6 8,-6"/>',
    ];

    /** Çekirdeğin (taban levha) üst yüz merkezi. */
    private const CORE = [250, 150];

    private const SLOPE = 0.57735;

    /**
     * Etiketi ve alt yazıyı temizler: boşları atar, uzunluğu sınırlar. Düğümü olmayan ya da etiketsiz girdi elenir.
     *
     * @param  array<int, array<string, mixed>>  $nodes  Her biri: label (zorunlu), caption, icon (`ICONS` anahtarı; akış düzeninde karo simgesi)
     * @return array<int, array{label: string, caption: string, icon: string|null}>
     */
    public static function nodes(array $nodes): array
    {
        $clean = [];

        foreach ($nodes as $node) {
            $label = trim((string) ($node['label'] ?? ''));

            if ($label === '') {
                continue;
            }

            $icon = (string) ($node['icon'] ?? '');

            $clean[] = [
                'label' => Str::limit($label, self::NODE_LABEL_LIMIT, '…'),
                'caption' => Str::limit(trim((string) ($node['caption'] ?? '')), self::CAPTION_LIMIT, '…'),
                'icon' => array_key_exists($icon, self::ICONS) ? $icon : null,
            ];
        }

        return array_slice($clean, 0, self::MAX_NODES);
    }

    public static function coreLabel(string $label): string
    {
        return Str::limit(trim($label), self::CORE_LABEL_LIMIT, '…');
    }

    /**
     * Kutunun üç yüzü ve ölçüleri.
     *
     * @return array{top: string, left: string, right: string, x: float, y: float, width: float, depth: float, height: float}
     */
    public static function box(float $x, float $y, float $width, float $height): array
    {
        $depth = $width * self::SLOPE;

        return [
            'top' => self::points([[$x, $y - $depth], [$x + $width, $y], [$x, $y + $depth], [$x - $width, $y]]),
            'left' => self::points([[$x - $width, $y], [$x, $y + $depth], [$x, $y + $depth + $height], [$x - $width, $y + $height]]),
            'right' => self::points([[$x + $width, $y], [$x, $y + $depth], [$x, $y + $depth + $height], [$x + $width, $y + $height]]),
            'x' => $x, 'y' => $y, 'width' => $width, 'depth' => $depth, 'height' => $height,
        ];
    }

    /**
     * Çekirdek: ince taban levha + üstünde etiketli blok.
     *
     * @return array{base: array<string, mixed>, block: array<string, mixed>, label: array{matrix: string, x: float, y: float}}
     */
    public static function core(): array
    {
        [$x, $y] = self::CORE;
        $block = self::box($x, $y - 40, 60, 40);

        return [
            'base' => self::box($x, $y, 96, 10),
            'block' => $block,
            // Etiket sol yüze yapışır: yüzün sol üst köşesinde başlayan, eksenleri yüzle hizalı dönüşüm.
            'label' => [
                'matrix' => sprintf('matrix(0.866 0.5 0 1 %s %s)', $block['x'] - $block['width'], $block['y']),
                'x' => round($block['width'] / 0.866 / 2, 2),
                'y' => 26,
            ],
        ];
    }

    /**
     * Düğümler: konum, kutu, etiket yeri, çekirdekten gelen yol ve bu düğümün animasyon zamanları.
     *
     * @param  array<int, array{label: string, caption: string}>  $nodes  `nodes()` çıktısı
     * @return array<int, array<string, mixed>>
     */
    public static function layout(array $nodes): array
    {
        $count = count($nodes);

        if ($count === 0) {
            return [];
        }

        $slice = 1 / $count;
        [$coreX, $coreY] = self::CORE;
        $placed = [];

        foreach (array_values($nodes) as $index => $node) {
            [$x, $y] = self::ANCHORS[$count][$index];
            $box = self::box($x, $y, 34, 18);
            $start = $index * $slice;

            $placed[] = $node + [
                'box' => $box,
                'label_x' => $x,
                'label_y' => round($y + $box['depth'] + $box['height'] + 16, 2),
                'path' => sprintf('M%s %s L%s %s', $coreX, $coreY, $x, $y),
                'timing' => self::timing($start, $slice),
            ];
        }

        return $placed;
    }

    /**
     * Akış düzeni: en çok üç karo iz eksenleri boyunca V biçiminde dizilir (gidiş, dönüş); her karonun üstünde konusunu anlatan bir simge
     * durur. Paket bir karonun üstünden sonrakine geçer, her adımda o adımın alt yazısı görünür; son karo koyu varış noktasıdır.
     *
     * @param  array<int, array{label: string, caption: string, icon: string|null}>  $nodes  `nodes()` çıktısı
     * @return array<int, array<string, mixed>>
     */
    public static function flow(array $nodes): array
    {
        $count = count($nodes);

        if ($count === 0) {
            return [];
        }

        $slice = 1 / $count;
        $placed = [];
        $previous = null;

        foreach (array_values($nodes) as $index => $node) {
            [$x, $y] = self::FLOW_ANCHORS[$count][$index];
            $box = self::box($x, $y, self::FLOW_WIDTH, self::FLOW_THICKNESS);
            $start = $index * $slice;

            $placed[] = $node + [
                'box' => $box,
                'goal' => $index === $count - 1,
                'icon_svg' => $node['icon'] !== null ? self::ICONS[$node['icon']] : null,
                'icon_transform' => sprintf('translate(%s %s) matrix(0.866 0.5 -0.866 0.5 0 0)', $x, $y),
                'label_x' => $x,
                'label_y' => round($y + $box['depth'] + self::FLOW_THICKNESS + 18, 2),
                'path' => $previous === null ? null : sprintf('M%s %s L%s %s', $previous[0], $previous[1], $x, $y),
                'timing' => self::stepTiming($start, $slice, $previous !== null),
            ];

            $previous = [$x, $y];
        }

        return $placed;
    }

    /**
     * Bir adımın SMIL anahtar zamanları: paket diliminin başında önceki bloktan çıkıp ilk yarısında varır (ilk adımda paket yoktur),
     * blok varışta yanar ve dilim sonunda söner; alt yazı dilim boyunca görünür.
     *
     * @return array{travel: array{times: string, points: string}, packet: array{times: string, values: string}, node: array{times: string, values: string}, caption: array{times: string, values: string}}
     */
    private static function stepTiming(float $start, float $slice, bool $travels): array
    {
        $fade = $slice * 0.06;
        $depart = $start + $fade;
        $arrive = $start + $slice * ($travels ? 0.45 : 0.1);
        $end = $start + $slice;

        return [
            'travel' => [
                'times' => self::times([0, $depart, $arrive, 1]),
                'points' => '0;0;1;1',
            ],
            'packet' => [
                'times' => self::times([0, $depart, $depart + $fade, $arrive, $arrive + $fade, 1]),
                'values' => '0;0;1;1;0;0',
            ],
            'node' => [
                'times' => self::times([0, $arrive - $fade, $arrive, $end - $fade, $end, 1]),
                'values' => '0;0;1;1;0;0',
            ],
            'caption' => [
                'times' => self::times([0, $start, $start + $fade, $end - $fade, $end, 1]),
                'values' => '0;0;1;1;0;0',
            ],
        ];
    }

    /** Döngü süresi (saniye). */
    public static function duration(int $nodeCount): int
    {
        return self::SLICE_SECONDS * max(1, $nodeCount);
    }

    /**
     * Bir düğüm diliminin SMIL anahtar zamanları (0..1). Dilimin ilk %10'u bekleme, sonraki %50'si yolculuk, kalanı varış ve
     * bekleyiştir; alt yazı dilim boyunca görünür ve uçlarda solar.
     *
     * @return array{crown: array{times: string, values: string}, travel: array{times: string, points: string}, packet: array{times: string, values: string}, node: array{times: string, values: string}, caption: array{times: string, values: string}}
     */
    private static function timing(float $start, float $slice): array
    {
        $depart = $start + $slice * 0.10;
        $arrive = $start + $slice * 0.60;
        $end = $start + $slice;
        $fade = $slice * 0.06;

        return [
            // Çekirdeğin üst yüzü paket yola çıkarken kısa süre yanar.
            'crown' => [
                'times' => self::times([0, $depart, $depart + $fade, $depart + $fade * 3, 1]),
                'values' => '0;0;0.9;0;0',
            ],
            'travel' => [
                'times' => self::times([0, $depart, $arrive, 1]),
                'points' => '0;0;1;1',
            ],
            'packet' => [
                'times' => self::times([0, $depart, $depart + $fade, $arrive, $arrive + $fade, 1]),
                'values' => '0;0;1;1;0;0',
            ],
            'node' => [
                'times' => self::times([0, $arrive - $fade, $arrive, $end - $fade, $end, 1]),
                'values' => '0;0;1;1;0;0',
            ],
            'caption' => [
                'times' => self::times([0, $start, $start + $fade, $end - $fade, $end, 1]),
                'values' => '0;0;1;1;0;0',
            ],
        ];
    }

    /**
     * Anahtar zamanlar: SMIL artan sırayı ister; sınırlar [0,1] aralığına çekilir ve küçük hesap sapması törpülenir.
     *
     * @param  array<int, float|int>  $times
     */
    private static function times(array $times): string
    {
        $previous = 0.0;
        $out = [];

        foreach ($times as $time) {
            $value = round(min(1.0, max($previous, (float) $time)), 4);
            $out[] = rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.') ?: '0';
            $previous = $value;
        }

        return implode(';', $out);
    }

    /** @param  array<int, array{0: float|int, 1: float|int}>  $points */
    private static function points(array $points): string
    {
        return implode(' ', array_map(static fn (array $point): string => round($point[0], 2).','.round($point[1], 2), $points));
    }
}

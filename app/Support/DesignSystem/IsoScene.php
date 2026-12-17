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

    /** Konuşma (`dialog`): soru balonuna sığan en uzun soru (karakter). */
    public const DIALOG_LABEL_LIMIT = 24;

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

    /**
     * Konuşma (`dialog`): iki izometrik duvar düzleminde (V biçiminde birleşen) soru ve cevap balonları. Ölçüler balonun kendi
     * düzlemindeki yerel birimlerdir; düzlem dönüşümleri `dialog()` çıktısındadır.
     */
    public const DIALOG_HEIGHT = 262;

    private const DIALOG_WIDTH = 210;

    private const DIALOG_BAR_WIDTH = 150;

    /** Kule silueti (`skyline`): zemin çizgisi, kule genişliği ve nihai yükseklikler. */
    public const SKYLINE_HEIGHT = 246;

    private const SKYLINE_GROUND = 190;

    private const SKYLINE_WIDTH = 34;

    private const SKYLINE_ANCHORS = [1 => [250], 2 => [170, 330], 3 => [120, 250, 380]];

    private const SKYLINE_TOWERS = [70, 120, 92];

    /** Merdiven (`steps`): zemin çizgisi, blok genişliği ve basamak yükseklikleri. */
    public const STEPS_HEIGHT = 254;

    private const STEPS_GROUND = 200;

    private const STEPS_WIDTH = 40;

    private const STEPS_ANCHORS = [1 => [250], 2 => [170, 330], 3 => [110, 250, 390]];

    private const STEPS_RISE = [44, 88, 132];

    /** Mektup (`letter`): zarf ve konum karosunun merkezleri; sayfa bu iki nokta arasında yay çizerek uçar. */
    public const LETTER_HEIGHT = 246;

    private const LETTER_FROM = [120, 170];

    private const LETTER_TO = [380, 170];

    /** Karo duvarı (`wall`): 3x3 karo; her dilimde bir sıra yükselir. */
    public const WALL_HEIGHT = 246;

    private const WALL_CENTER = [250, 104];

    private const WALL_STEP = 38;

    private const WALL_TILE = 32;

    private const WALL_RISE = 26;

    /** Yayın (`press`): sol düzlemde yazı sayfası, sağ düzlemde dizin panosu; iki düzlem V biçiminde birleşir. */
    public const PRESS_HEIGHT = 266;

    private const PRESS_WIDTH = 200;

    private const PRESS_SHEET = 118;

    /** Dizin panosundaki satırların üst kenarları (pano koordinatı). */
    private const PRESS_ROWS = [16, 48, 80];

    /** Çekirdeğin (taban levha) üst yüz merkezi. */
    private const CORE = [250, 150];

    private const SLOPE = 0.57735;

    /**
     * Etiketi ve alt yazıyı temizler: boşları atar, uzunluğu sınırlar. Düğümü olmayan ya da etiketsiz girdi elenir.
     *
     * @param  array<int, array<string, mixed>>  $nodes  Her biri: label (zorunlu), caption, icon (`ICONS` anahtarı; akış düzeninde karo simgesi)
     * @param  int  $labelLimit  Etiket karakter sınırı (konuşma düzeninde soru balonuna göre daha geniştir)
     * @return array<int, array{label: string, caption: string, icon: string|null}>
     */
    public static function nodes(array $nodes, int $labelLimit = self::NODE_LABEL_LIMIT): array
    {
        $clean = [];

        foreach ($nodes as $node) {
            $label = trim((string) ($node['label'] ?? ''));

            if ($label === '') {
                continue;
            }

            $icon = (string) ($node['icon'] ?? '');

            $clean[] = [
                'label' => Str::limit($label, $labelLimit, '…'),
                'caption' => Str::limit(trim((string) ($node['caption'] ?? '')), self::CAPTION_LIMIT, '…'),
                'icon' => array_key_exists($icon, self::ICONS) ? $icon : null,
            ];
        }

        return array_slice($clean, 0, self::MAX_NODES);
    }

    /** Konuya özel düzenler: işaretlemesi `components/ui/iso-scene/{düzen}.blade.php` dosyasındadır. */
    private const THEMED_LAYOUTS = ['dialog', 'skyline', 'steps', 'letter', 'wall', 'press'];

    /** Etiketi bir yüzeye (soru balonu, sayfa başlığı) yazılan düzenler: etiket sınırı daha geniştir. */
    private const WIDE_LABEL_LAYOUTS = ['dialog', 'press'];

    /** Düzen konuya özel mi (kendi işaretleme dosyası var mı)? */
    public static function isThemed(string $layout): bool
    {
        return in_array($layout, self::THEMED_LAYOUTS, true);
    }

    /** Düzenin etiket karakter sınırı. */
    public static function labelLimit(string $layout): int
    {
        return in_array($layout, self::WIDE_LABEL_LAYOUTS, true) ? self::DIALOG_LABEL_LIMIT : self::NODE_LABEL_LIMIT;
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
     * Konuşma düzeni: sol düzlemde soru balonu, sağ düzlemde cevap balonu durur. Her döngü diliminde bir soru sorulur; cevap
     * balonunda önce üç nokta (yazıyor) belirir, sonra cevap çubukları dolar, onay işareti çıkar ve cevap metni (alt yazı) görünür.
     * Hareket azaltmada ilk soru ve dolu cevap çubukları sabit kalır.
     *
     * @param  array<int, array{label: string, caption: string, icon: string|null}>  $nodes  `nodes()` çıktısı
     * @return array<string, mixed>
     */
    public static function dialog(array $nodes): array
    {
        $count = count($nodes);

        if ($count === 0) {
            return [];
        }

        $slice = 1 / $count;
        $items = [];

        foreach (array_values($nodes) as $index => $node) {
            $items[] = $node + ['timing' => self::stepTiming($index * $slice, $slice, false)];
        }

        return [
            'items' => $items,
            'width' => self::DIALOG_WIDTH,
            'bar_width' => self::DIALOG_BAR_WIDTH,
            'question_plane' => 'translate(55 40) matrix(0.866 0.5 0 1 0 0)',
            'answer_plane' => 'translate(262 145) matrix(0.866 -0.5 0 1 0 0)',
            'dots' => self::windows($count, 0.02, 0.30),
            'bar_first' => self::grow($count, 0.34, 0.58, self::DIALOG_BAR_WIDTH),
            'bar_second' => self::grow($count, 0.42, 0.66, self::DIALOG_BAR_WIDTH * 0.66),
            'check' => self::windows($count, 0.66, 0.96),
        ];
    }

    /**
     * Her dilimde [başlangıç, bitiş] kesri arasında görünen bir öğenin opaklık zamanları (döngü boyunca).
     *
     * @return array{times: string, values: string}
     */
    private static function windows(int $count, float $from, float $to): array
    {
        $slice = 1 / $count;
        $fade = $slice * 0.03;
        $times = [0];
        $values = [0];

        for ($index = 0; $index < $count; $index++) {
            $start = $index * $slice;
            array_push($times, $start + $slice * $from, $start + $slice * $from + $fade, $start + $slice * $to, $start + $slice * $to + $fade);
            array_push($values, 0, 1, 1, 0);
        }

        $times[] = 1;
        $values[] = 0;

        return ['times' => self::times($times), 'values' => implode(';', $values)];
    }

    /**
     * Her dilimde bir çubuğun genişliği: boşken sıfır, [başlangıç, bitiş] arasında tam genişliğe uzar, dilim sonuna doğru söner.
     *
     * @return array{times: string, values: string}
     */
    private static function grow(int $count, float $from, float $to, float $full): array
    {
        $slice = 1 / $count;
        $times = [0];
        $values = [0];

        for ($index = 0; $index < $count; $index++) {
            $start = $index * $slice;
            array_push($times, $start + $slice * $from, $start + $slice * $to, $start + $slice * 0.96, $start + $slice * 0.97);
            array_push($values, 0, $full, $full, 0);
        }

        $times[] = 1;
        $values[] = 0;

        return ['times' => self::times($times), 'values' => implode(';', array_map(static fn ($value): string => (string) round((float) $value, 1), $values))];
    }

    /**
     * Kule silueti: her dilimde bir kule zeminden yükselir, tepesine bayrak dikilir ve alt yazı (projenin türü) görünür; kuleler döngü
     * sonuna kadar ayakta kalır, sonra sahne sıfırlanır. Her yüzün `points` değeri SMIL ile büyür.
     *
     * @param  array<int, array{label: string, caption: string, icon: string|null}>  $nodes  `nodes()` çıktısı
     * @return array<int, array<string, mixed>>
     */
    public static function skyline(array $nodes): array
    {
        $count = count($nodes);

        if ($count === 0) {
            return [];
        }

        $slice = 1 / $count;
        $placed = [];

        foreach (array_values($nodes) as $index => $node) {
            $x = (float) self::SKYLINE_ANCHORS[$count][$index];
            $ground = (float) self::SKYLINE_GROUND;
            $rise = (float) self::SKYLINE_TOWERS[$index];
            $low = self::box($x, $ground - 4, self::SKYLINE_WIDTH, 4);
            $high = self::box($x, $ground - $rise, self::SKYLINE_WIDTH, $rise);
            $start = $index * $slice;
            $times = self::times([0, $start + $slice * 0.08, $start + $slice * 0.5, 0.95, 0.99, 1]);

            $placed[] = $node + [
                'base' => self::box($x, $ground, self::SKYLINE_WIDTH + 14, 5),
                'tower' => $high,
                'faces' => array_map(
                    static fn (string $face): array => ['face' => $face, 'values' => implode(';', [$low[$face], $low[$face], $high[$face], $high[$face], $low[$face], $low[$face]]), 'times' => $times],
                    ['left', 'right', 'top'],
                ),
                'flag' => ['x' => $x, 'y' => $ground - $rise, 'rise' => $rise - 4, 'times' => $times],
                'label_x' => $x,
                'label_y' => round($ground + $low['depth'] + 5 + 16, 2),
                'timing' => self::stepTiming($start, $slice, false),
            ];
        }

        return $placed;
    }

    /**
     * Merdiven: yükselen bloklar; bir top basamaktan basamağa çıkar, son blok koyudur ve üstüne bayrak dikilidir. Her adımın alt yazısı dilim boyunca görünür.
     *
     * @param  array<int, array{label: string, caption: string, icon: string|null}>  $nodes  `nodes()` çıktısı
     * @return array<int, array<string, mixed>>
     */
    public static function steps(array $nodes): array
    {
        $count = count($nodes);

        if ($count === 0) {
            return [];
        }

        $slice = 1 / $count;
        $placed = [];
        $previous = null;

        foreach (array_values($nodes) as $index => $node) {
            $x = (float) self::STEPS_ANCHORS[$count][$index];
            $rise = (float) self::STEPS_RISE[$count === 3 ? $index : (int) round($index * 2 / max(1, $count - 1))];
            $top = self::STEPS_GROUND - $rise;
            $box = self::box($x, $top, self::STEPS_WIDTH, $rise);
            $start = $index * $slice;

            $placed[] = $node + [
                'box' => $box,
                'goal' => $index === $count - 1,
                'top' => [$x, $top],
                'path' => $previous === null ? null : sprintf('M%s %s L%s %s', $previous[0], $previous[1], $x, $top),
                'label_x' => $x,
                'label_y' => round(self::STEPS_GROUND + $box['depth'] + 16, 2),
                'timing' => self::stepTiming($start, $slice, $previous !== null),
            ];

            $previous = [$x, $top];
        }

        return $placed;
    }

    /**
     * Mektup: solda zarf, sağda konum karosu; her dilimde zarftan bir sayfa yükselip yay çizerek konuma uçar, varışta halka yayılır ve
     * alt yazı görünür. İlk iki düğümün etiketi zarfın ve konumun etiketidir; tüm alt yazılar sırayla gösterilir.
     *
     * @param  array<int, array{label: string, caption: string, icon: string|null}>  $nodes  `nodes()` çıktısı
     * @return array<string, mixed>
     */
    public static function letter(array $nodes): array
    {
        $count = count($nodes);

        if ($count === 0) {
            return [];
        }

        [$fromX, $fromY] = self::LETTER_FROM;
        [$toX, $toY] = self::LETTER_TO;
        $envelope = self::box((float) $fromX, (float) $fromY, 58, 12);
        $slice = 1 / $count;
        $trips = [];

        foreach (array_values($nodes) as $index => $node) {
            $start = $index * $slice;
            $timing = self::stepTiming($start, $slice, true);
            $arrive = $start + $slice * 0.45;

            $trips[] = $node + [
                'timing' => $timing,
                'ripple' => ['times' => self::times([0, $arrive, $arrive + $slice * 0.3, 1]), 'opacity' => '0;0.8;0;0', 'rx' => '10;10;46;46', 'ry' => '6;6;27;27'],
            ];
        }

        return [
            'trips' => $trips,
            'envelope' => $envelope,
            'flap' => self::points([[$fromX - 58, $fromY], [$fromX + 58, $fromY], [$fromX, $fromY + $envelope['depth'] * 0.5]]),
            'tile' => self::box((float) $toX, (float) $toY, 44, 8),
            'pin' => ['x' => $toX, 'y' => $toY - 18],
            'path' => sprintf('M%s %s Q%s %s %s %s', $fromX, $fromY - 14, ($fromX + $toX) / 2, 6, $toX, $toY - 20),
            'ripple_at' => [$toX, $toY],
            'envelope_label_y' => round($fromY + $envelope['depth'] + 12 + 16, 2),
            'from_x' => $fromX,
            'to_x' => $toX,
        ];
    }

    /**
     * Karo duvarı: 3x3 karo diziliminde her dilimde bir sıra karo zeminden yükselir ve döngü sonuna kadar yerinde kalır; ortadaki karo
     * koyudur. Dilimin etiketi (sıra adı) karoların altında, alt yazısı sahnenin üstünde görünür.
     *
     * @param  array<int, array{label: string, caption: string, icon: string|null}>  $nodes  `nodes()` çıktısı
     * @return array{tiles: array<int, array<string, mixed>>, slides: array<int, array<string, mixed>>, label_y: float}
     */
    public static function wall(array $nodes): array
    {
        $count = count($nodes);

        if ($count === 0) {
            return ['tiles' => [], 'slides' => [], 'label_y' => 0.0];
        }

        [$cx, $cy] = self::WALL_CENTER;
        $slice = 1 / $count;
        $tiles = [];

        for ($row = 0; $row < 3; $row++) {
            for ($column = 0; $column < 3; $column++) {
                $x = $cx + ($column - $row) * self::WALL_STEP;
                $y = $cy + ($column + $row) * self::WALL_STEP / 2;
                $low = self::box($x, $y - 4, self::WALL_TILE, 4);
                $high = self::box($x, $y - self::WALL_RISE, self::WALL_TILE, self::WALL_RISE);
                $start = min($row, $count - 1) * $slice;
                $times = self::times([0, $start + $slice * 0.08, $start + $slice * 0.5, 0.95, 0.99, 1]);

                $tiles[] = [
                    'order' => $row + $column,
                    'goal' => $row === 1 && $column === 1,
                    'final' => $high,
                    'faces' => array_map(
                        static fn (string $face): array => ['face' => $face, 'values' => implode(';', [$low[$face], $low[$face], $high[$face], $high[$face], $low[$face], $low[$face]]), 'times' => $times],
                        ['left', 'right', 'top'],
                    ),
                ];
            }
        }

        usort($tiles, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        $slides = [];

        foreach (array_values($nodes) as $index => $node) {
            $slides[] = $node + ['timing' => self::stepTiming($index * $slice, $slice, false)];
        }

        return ['tiles' => $tiles, 'slides' => $slides, 'label_y' => round($cy + 2 * self::WALL_STEP + self::WALL_TILE / 2 + 28, 2)];
    }

    /**
     * Yayın düzeni: sol düzlemde kapaklı yazı sayfası, sağ düzlemde koyu dizin panosu. Her dilimde panodaki sıradaki satır yanar,
     * sayfanın başlığı o yazının etiketine döner ve metin satırları baştan dolar; alt yazı (yazının konusu) sahnenin üstünde görünür.
     * Hareket azaltmada ilk başlık, dolu satırlar ve ilk pano satırı sabit kalır.
     *
     * @param  array<int, array{label: string, caption: string, icon: string|null}>  $nodes  `nodes()` çıktısı
     * @return array<string, mixed>
     */
    public static function press(array $nodes): array
    {
        $count = count($nodes);

        if ($count === 0) {
            return [];
        }

        $slice = 1 / $count;
        $items = [];

        foreach (array_values($nodes) as $index => $node) {
            $items[] = $node + ['timing' => self::stepTiming($index * $slice, $slice, false)];
        }

        $text = self::PRESS_WIDTH - 28;

        return [
            'items' => $items,
            'width' => self::PRESS_WIDTH,
            'height' => self::PRESS_SHEET,
            'rows' => self::PRESS_ROWS,
            'text_width' => $text,
            // İki düzlem ortadan (x = 250) simetriktir: sayfa sağa doğru iner, pano sağa doğru yükselir.
            'sheet_plane' => 'translate(57 34) matrix(0.866 0.5 0 1 0 0)',
            'board_plane' => 'translate(270 134) matrix(0.866 -0.5 0 1 0 0)',
            'line_first' => self::grow($count, 0.14, 0.44, $text),
            'line_second' => self::grow($count, 0.24, 0.54, round($text * 0.7, 1)),
        ];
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

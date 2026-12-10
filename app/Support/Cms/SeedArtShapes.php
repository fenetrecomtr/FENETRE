<?php

namespace App\Support\Cms;

use App\Support\DesignSystem\TokenCatalog;

/**
 * Tohum çizimlerinin ortak yapı taşları: tasarım sisteminin renk token'ları ve düz SVG şekil üreticileri.
 *
 * Renk sabitleri değer değil TOKEN ADIDIR: SVG `<img>` ile gösterildiği için CSS değişkeni okuyamaz, bu yüzden her üretici
 * adı çizim anında `TokenCatalog` ile `tokens.css` değerine çevirir (ikinci bir palet yoktur). Üretilen çıktı yalnızca düz
 * şekil (dikdörtgen, daire, çizgi, yol) içerir: yazı, betik, bağlantı ve satır içi stil taşımaz.
 */
final class SeedArtShapes
{
    /** Sayfa zemini. */
    public const BACKGROUND = 'color-muted';

    /** Kart ve panel yüzeyi. */
    public const SURFACE = 'color-card';

    /** İnce ve vurgulu ayraç. */
    public const BORDER = 'color-border';

    public const BORDER_STRONG = 'color-border-strong';

    /** İkincil yüzey. */
    public const SECONDARY = 'color-secondary';

    /** Yer tutucu metin çubukları: soluk ve koyu. */
    public const TEXT_FAINT = 'color-input';

    public const INK = 'color-foreground';

    /** Tek vurgu rengi ve açık zemini. */
    public const PRIMARY = 'color-primary';

    public const PRIMARY_SOFT = 'color-primary-soft';

    /** Durum tonları yalnız açık zemin olarak kullanılır; koyu durum rengi çizime girmez (vurgu + nötr + yumuşak ton). */
    public const SUCCESS_SOFT = 'color-success-soft';

    public const WARNING_SOFT = 'color-warning-soft';

    public const INFO_SOFT = 'color-info-soft';

    private static ?TokenCatalog $tokens = null;

    /** Renk token adının onaltılık değeri. */
    public static function paint(string $token): string
    {
        return (self::$tokens ??= new TokenCatalog)->color($token);
    }

    /** Dolgulu dikdörtgen (isteğe bağlı 1 px kenarlık). */
    public static function rect(float $x, float $y, float $width, float $height, string $fill, float $radius = 4, ?string $stroke = null, ?float $opacity = null): string
    {
        return '<rect x="'.self::n($x).'" y="'.self::n($y).'" width="'.self::n($width).'" height="'.self::n($height).'" rx="'.self::n($radius).'" fill="'.self::paint($fill).'"'
            .($stroke !== null ? ' stroke="'.self::paint($stroke).'"' : '')
            .($opacity !== null ? ' opacity="'.self::n($opacity).'"' : '').'/>';
    }

    /** Beyaz yüzeyli, ince kenarlıklı kart. */
    public static function card(float $x, float $y, float $width, float $height, float $radius = 8): string
    {
        return self::rect($x + 0.5, $y + 0.5, $width - 1, $height - 1, self::SURFACE, $radius, self::BORDER);
    }

    /** Yer tutucu metin çubuğu (yarım yuvarlak uçlu). */
    public static function bar(float $x, float $y, float $width, string $fill = self::BORDER_STRONG, float $height = 8): string
    {
        return self::rect($x, $y, $width, $height, $fill, $height / 2);
    }

    /** Dolgulu daire. */
    public static function circle(float $cx, float $cy, float $radius, string $fill, ?float $opacity = null): string
    {
        return '<circle cx="'.self::n($cx).'" cy="'.self::n($cy).'" r="'.self::n($radius).'" fill="'.self::paint($fill).'"'
            .($opacity !== null ? ' opacity="'.self::n($opacity).'"' : '').'/>';
    }

    /** Yalnız çizgisi olan daire (halka ve ilerleme yayı); `$dash` verilirse `uzunluk çevre` çiftidir. */
    public static function ring(float $cx, float $cy, float $radius, string $stroke, float $width, ?string $dash = null): string
    {
        return '<circle cx="'.self::n($cx).'" cy="'.self::n($cy).'" r="'.self::n($radius).'" fill="none" stroke="'.self::paint($stroke).'" stroke-width="'.self::n($width).'"'
            .($dash !== null ? ' stroke-dasharray="'.$dash.'" stroke-linecap="round" transform="rotate(-90 '.self::n($cx).' '.self::n($cy).')"' : '').'/>';
    }

    /** Düz çizgi. */
    public static function line(float $x1, float $y1, float $x2, float $y2, string $stroke = self::BORDER, float $width = 1): string
    {
        return '<line x1="'.self::n($x1).'" y1="'.self::n($y1).'" x2="'.self::n($x2).'" y2="'.self::n($y2).'" stroke="'.self::paint($stroke).'" stroke-width="'.self::n($width).'"/>';
    }

    /**
     * Kırık çizgi (grafik eğrisi) ve isteğe bağlı alan dolgusu.
     *
     * @param  list<array{0: float|int, 1: float|int}>  $points
     */
    public static function polyline(array $points, string $stroke, float $width = 3, ?float $baseline = null, ?string $areaFill = null): string
    {
        $list = implode(' ', array_map(fn (array $point): string => self::n($point[0]).','.self::n($point[1]), $points));
        $svg = '';

        if ($baseline !== null && $areaFill !== null && $points !== []) {
            $first = $points[0];
            $last = array_last($points);
            $svg .= '<polygon points="'.self::n($first[0]).','.self::n($baseline).' '.$list.' '.self::n($last[0]).','.self::n($baseline).'" fill="'.self::paint($areaFill).'"/>';
        }

        return $svg.'<polyline points="'.$list.'" fill="none" stroke="'.self::paint($stroke).'" stroke-width="'.self::n($width).'" stroke-linecap="round" stroke-linejoin="round"/>';
    }

    /** Durum rozeti: açık zeminli kapsül ve içinde renkli nokta. */
    public static function badge(float $x, float $y, string $soft, string $strong, float $width = 64): string
    {
        return self::rect($x, $y, $width, 20, $soft, 10).self::circle($x + 12, $y + 10, 3.5, $strong).self::bar($x + 22, $y + 7, $width - 34, $strong, 6);
    }

    /** SVG belgesini sarar; ardışık boşlukları atıp tek satıra indirir. */
    public static function document(int $width, int $height, string $content, string $background = self::BACKGROUND): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'">'
            .'<rect width="'.$width.'" height="'.$height.'" fill="'.self::paint($background).'"/>'
            .preg_replace('/\s*\n\s*/', '', trim($content))
            .'</svg>';
    }

    /** Sayıyı gereksiz ondalık ve sondaki sıfır olmadan yazar. */
    private static function n(float|int $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }
}

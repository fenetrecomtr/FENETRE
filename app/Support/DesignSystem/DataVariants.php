<?php

namespace App\Support\DesignSystem;

/**
 * Veri ve içerik bileşenlerinin varyant, boyut ve seçenek listelerinin TEK tanımı: Blade bileşenleri değerlerini buradan
 * doğrular (`ComponentVariants`), manifest (`Manifest/Data`) aynı listeleri buradan okur.
 */
final class DataVariants
{
    private const SIZES = ['sm', 'md'];

    private const ALIGNMENTS = ['start', 'center', 'end'];

    private const PLAN_LAYOUTS = ['card', 'row'];

    /** Bileşen => [varyantlar (ilki varsayılan), boyutlar, varsayılan boyut]. */
    private const COMPONENTS = [
        'accordion' => [['default', 'separated', 'flush'], [], null],
        'callout' => [['default', 'info', 'success', 'warning', 'destructive'], [], null],
        'card' => [['default', 'outline', 'muted', 'ghost'], self::SIZES, null],
        'contact-list' => [['grid', 'compact', 'cards'], [], null],
        'description-list' => [['stacked', 'inline', 'divided'], self::SIZES, null],
        'heading' => [[], ['xs', 'sm', 'base', 'lg', 'xl', '2xl'], null],
        'link' => [['default', 'muted', 'plain'], [], null],
        'list' => [['plain', 'divided', 'boxed'], self::SIZES, null],
        'page-header' => [['default', 'muted'], [], null],
        'pagination' => [['default', 'simple'], self::SIZES, null],
        'post-meta' => [[], ['xs', 'sm'], 'xs'],
        'price' => [[], ['md', 'lg'], 'lg'],
        'progress' => [['default', 'success', 'warning', 'destructive'], self::SIZES, null],
        'prose' => [[], ['base', 'sm'], 'base'],
        'quote' => [['default', 'card', 'plain'], [], null],
        'stat' => [['default', 'card'], [], null],
        'table' => [['default', 'striped', 'plain'], self::SIZES, null],
        'table-of-contents' => [['default', 'rail'], [], null],
        'tabs' => [['line', 'pill'], self::SIZES, null],
        'tag-list' => [['soft', 'outline', 'plain'], self::SIZES, null],
        'text' => [['body', 'lead', 'small', 'caption', 'eyebrow'], [], null],
        'timeline' => [['default', 'icon'], self::SIZES, null],
    ];

    /** Ek seçenek eksenleri: `bileşen.eksen` => izinli değerler (ilki varsayılan). */
    private const OPTIONS = [
        'accordion.item.as' => ['h2', 'h3', 'h4', 'h5', 'h6'],
        'breadcrumb.separator' => ['dot', 'chevron'],
        'cell-grid.columns' => ['2', '3', '4'],
        'card.as' => ['div', 'article', 'section', 'aside', 'li'],
        'card.title.as' => ['h3', 'h2', 'h4', 'h5', 'h6', 'p'],
        'iso-scene.layout' => ['hub', 'flow', 'dialog', 'skyline', 'steps', 'letter', 'wall', 'press'],
        'heading.tone' => ['default', 'muted'],
        'list.marker' => ['none', 'disc', 'decimal', 'index'],
        'page-header.align' => ['start', 'center'],
        'page-header.as' => ['h1', 'h2'],
        'plan.layout' => self::PLAN_LAYOUTS,
        'plan.group.layout' => self::PLAN_LAYOUTS,
        'section-head.actionAlign' => ['end', 'center'],
        'stat.group.columns' => ['3', '2', '4', '5'],
        'stat.sentiment' => ['positive', 'negative', 'neutral'],
        'stat.tone' => ['success', 'warning', 'destructive', 'info', 'muted'],
        'stat.trend' => ['up', 'down', 'flat'],
        'table.responsive' => ['scroll', 'stack'],
        'table.cell.align' => self::ALIGNMENTS,
        'table.head.align' => self::ALIGNMENTS,
        'table.head.sort' => ['none', 'asc', 'desc'],
        'text.as' => ['p', 'span', 'div', 'small', 'li'],
        'text.tone' => ['default', 'muted'],
        'timeline.item.status' => ['default', 'complete', 'current', 'upcoming'],
    ];

    /** Bileşenin varyant/boyut sözleşmesi. */
    public static function for(string $component): ComponentVariants
    {
        return new ComponentVariants('x-ui.'.$component, ...self::COMPONENTS[$component]);
    }

    /**
     * Ek eksenin izinli değerleri.
     *
     * @return list<string>
     */
    public static function allowed(string $axis): array
    {
        return self::OPTIONS[$axis];
    }

    /** Ek ekseni doğrular; boş değer listenin ilkidir. */
    public static function option(string $axis, ?string $value): string
    {
        $separator = (int) strrpos($axis, '.');

        return ComponentVariants::pick('x-ui.'.substr($axis, 0, $separator), substr($axis, $separator + 1), $value, self::OPTIONS[$axis], self::OPTIONS[$axis][0]);
    }

    /** Boş bırakılabilen ek eksen: verilmezse null (nitelik yazılmaz). */
    public static function optionOrNull(string $axis, ?string $value): ?string
    {
        return blank($value) ? null : self::option($axis, $value);
    }
}

<?php

namespace App\Support\DesignSystem;

use LogicException;

/**
 * Temel ve form bileşenlerinin varyant, boyut ve seçenek listelerinin TEK tanımı: Blade bileşenleri değerlerini buradan
 * doğrular (`ComponentVariants`), manifest (`Manifest/Primitives`, `Manifest/Forms`) aynı listeleri buradan okur.
 * Düğme görünümü ayrı sözleşmededir (`ButtonStyle`).
 */
final class PrimitiveVariants
{
    private const SIZES = ['sm', 'md', 'lg'];

    /**
     * Ek seçenek eksenleri: `bileşen.eksen` => izinli değerler (ilki varsayılan).
     *
     * @var array<string, list<string>>
     */
    private const OPTIONS = [
        'address.as' => ['address', 'span'],
        'alert.live' => ['auto', 'polite', 'off'],
        'button.type' => ['button', 'submit', 'reset'],
        'avatar.shape' => ['circle', 'square'],
        'block.spacing' => ['md', 'sm', 'lg'],
        'block.tone' => ['default', 'muted', 'brand'],
        'captcha.mode' => ['auto', 'explicit'],
        'chip-group.as' => ['nav', 'group'],
        'choice-group.layout' => ['stack', 'row'],
        'empty-state.as' => ['h3', 'h2', 'h4', 'h5', 'h6', 'p'],
        'empty-state.recipe' => ['first-use', 'no-results', 'error'],
        'field.help-placement' => ['after', 'before'],
        'field.orientation' => ['vertical', 'horizontal'],
        'form.layout' => ['stack', 'inline', 'plain'],
        'form.method' => ['post', 'get', 'put', 'patch', 'delete'],
        'icon-line.as' => ['div', 'li'],
        'icon-line.tone' => ['success', 'muted'],
        'label.as' => ['label', 'legend'],
        'literal.as' => ['span', 'code'],
        'message-thread.item.side' => ['own', 'team'],
        'separator.orientation' => ['horizontal', 'vertical'],
        'skeleton.recipe' => ['card', 'list'],
        'summary-row.as' => ['div', 'li'],
        'summary-row.tone' => ['default', 'success'],
    ];

    /** Uyarının hemen okunması gereken varyantları (`role="alert"`); diğerleri kibar duyurudur (`role="status"`). */
    private const ASSERTIVE_ALERTS = ['warning', 'destructive'];

    /** Ekin durumunu ayrıca yazıyla söyleyen durumlar (renge bağlı kalmasın). */
    private const ANNOUNCED_ATTACHMENTS = ['uploading', 'error'];

    public static function isAssertiveAlert(string $variant): bool
    {
        return in_array($variant, self::ASSERTIVE_ALERTS, true);
    }

    public static function hasAttachmentStateText(string $status): bool
    {
        return in_array($status, self::ANNOUNCED_ATTACHMENTS, true);
    }

    /** Bileşenin varyant/boyut sözleşmesi. */
    public static function for(string $component): ComponentVariants
    {
        [$variants, $sizes, $default] = match ($component) {
            'alert' => [['default', 'info', 'success', 'warning', 'destructive'], [], null],
            'attachment' => [['ready', 'uploading', 'stored', 'error'], [], null],
            'avatar', 'avatar-group', 'input', 'number-stepper', 'segmented', 'select', 'spinner' => [[], self::SIZES, null],
            'badge' => [['default', 'secondary', 'outline', 'soft', 'destructive', 'success', 'warning', 'info'], self::SIZES, null],
            'byline', 'icon-line' => [[], ['sm', 'md'], $component === 'byline' ? 'sm' : 'md'],
            'chip' => [['outline', 'soft'], ['sm', 'md'], null],
            'empty-state' => [['default', 'dashed', 'card'], ['sm', 'md'], null],
            // Heroicons ailesi: o (outline), s (solid), m (mini), c (micro).
            'icon' => [['o', 's', 'm', 'c'], ['xs', 'sm', 'md', 'lg'], null],
            'input-group' => [['inline', 'filled'], self::SIZES, null],
            'skeleton' => [['rect', 'text', 'circle'], self::SIZES, null],
            default => throw new LogicException("x-ui.{$component} has no variant contract."),
        };

        return new ComponentVariants('x-ui.'.$component, $variants, $sizes, $default);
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
        return ComponentVariants::pick('x-ui.'.substr($axis, 0, (int) strrpos($axis, '.')), substr($axis, (int) strrpos($axis, '.') + 1), $value, self::OPTIONS[$axis], self::OPTIONS[$axis][0]);
    }

    /** Boş bırakılabilen ek eksen (verilmezse nitelik yazılmaz). */
    public static function optionOrNull(string $axis, ?string $value): ?string
    {
        return $value === null || $value === '' ? null : self::option($axis, $value);
    }
}

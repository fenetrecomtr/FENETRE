<?php

namespace App\Support\DesignSystem;

/**
 * Katman bileşenlerinin (dialog, sheet, popover, menü, ipucu, seçim listesi, toast) seçenek sözleşmeleri. Bileşenler izinli
 * değerleri buradan okur, manifest aynı listeleri belgeler; bilinmeyen değerin davranışı `ComponentVariants`'tadır.
 */
final class OverlayStyle
{
    /** Çekmece kenarları; `right` satır sonu, `left` satır başıdır (RTL'de ayna görüntüsü). */
    public const SHEET_SIDES = ['right', 'left', 'top', 'bottom'];

    /** Yüzen panelin (popover, dropdown menü) tetikleyiciye göre yerleşimleri; ilki varsayılandır. */
    public const FLOATING_PLACEMENTS = ['bottom-start', 'bottom-end', 'bottom', 'top-start', 'top-end', 'top', 'right', 'left'];

    /** `x-ui.overlay-trigger` türleri; ilki varsayılandır. */
    public const TRIGGER_TYPES = ['dialog', 'popover'];

    /** Yüzen panel tetikleyicisinin açtığı yüzey türü (`aria-haspopup`). */
    public const POPUPS = ['dialog', 'menu'];

    /** İpucu yerleşimleri (fiziksel yönler); ilki varsayılandır. */
    public const TOOLTIP_PLACEMENTS = ['top', 'bottom', 'left', 'right'];

    /** Hover kartı yerleşimleri ve hizaları; ilkleri varsayılandır. */
    public const HOVER_CARD_PLACEMENTS = ['bottom', 'top'];

    public const HOVER_CARD_ALIGNS = ['start', 'center', 'end'];

    /** Pencere: varyant erişilebilirlik rolüdür. */
    public static function dialog(): ComponentVariants
    {
        return new ComponentVariants('x-ui.dialog', ['dialog', 'alertdialog'], ['sm', 'md', 'lg']);
    }

    public static function alertDialog(): ComponentVariants
    {
        return new ComponentVariants('x-ui.alert-dialog', ['default', 'destructive']);
    }

    public static function menuItem(): ComponentVariants
    {
        return new ComponentVariants('x-ui.dropdown-item', ['default', 'destructive']);
    }

    public static function selectMenu(): ComponentVariants
    {
        return new ComponentVariants('x-ui.select-menu', ['default'], ['sm', 'md', 'lg']);
    }

    public static function toast(): ComponentVariants
    {
        return new ComponentVariants('x-ui.toast', ['default', 'info', 'success', 'warning', 'destructive']);
    }

    /** Katman tetikleyicisinin türü; bilinmeyen değerin davranışı `ComponentVariants::pick`'tedir. */
    public static function triggerType(?string $type): string
    {
        return ComponentVariants::pick('x-ui.overlay-trigger', 'type', $type, self::TRIGGER_TYPES, self::TRIGGER_TYPES[0]);
    }

    /** Çekmece kenarı; verilmemişse null (ortadaki pencere). */
    public static function side(string $component, ?string $side): ?string
    {
        return $side === null || $side === '' ? null : ComponentVariants::pick($component, 'side', $side, self::SHEET_SIDES, self::SHEET_SIDES[0]);
    }

    public static function floatingPlacement(string $component, ?string $placement): string
    {
        return ComponentVariants::pick($component, 'placement', $placement, self::FLOATING_PLACEMENTS, self::FLOATING_PLACEMENTS[0]);
    }

    public static function popup(?string $popup): string
    {
        return ComponentVariants::pick('x-ui.floating.trigger', 'popup', $popup, self::POPUPS, self::POPUPS[0]);
    }

    public static function tooltipPlacement(?string $placement): string
    {
        return ComponentVariants::pick('x-ui.tooltip', 'placement', $placement, self::TOOLTIP_PLACEMENTS, self::TOOLTIP_PLACEMENTS[0]);
    }

    public static function hoverCardPlacement(?string $placement): string
    {
        return ComponentVariants::pick('x-ui.hover-card', 'placement', $placement, self::HOVER_CARD_PLACEMENTS, self::HOVER_CARD_PLACEMENTS[0]);
    }

    public static function hoverCardAlign(?string $align): string
    {
        return ComponentVariants::pick('x-ui.hover-card', 'align', $align, self::HOVER_CARD_ALIGNS, self::HOVER_CARD_ALIGNS[0]);
    }
}

<?php

namespace App\Support\DesignSystem;

/** Gezinme bileşenlerinin (alt bilgi, dil değiştirici) seçenek sözleşmeleri; bilinmeyen değer davranışı `ComponentVariants`'tadır. */
final class NavigationStyle
{
    /** Dil menüsü panelinin açılma yönü ve hizası; ilkleri varsayılandır. */
    public const LANGUAGE_PLACEMENTS = ['bottom', 'top'];

    public const LANGUAGE_ALIGNS = ['end', 'start'];

    public static function footer(): ComponentVariants
    {
        return new ComponentVariants('x-ui.footer', ['default', 'slim']);
    }

    public static function languageSwitcher(): ComponentVariants
    {
        return new ComponentVariants('x-ui.language-switcher', ['menu', 'list']);
    }

    public static function languagePlacement(?string $placement): string
    {
        return ComponentVariants::pick('x-ui.language-switcher', 'placement', $placement, self::LANGUAGE_PLACEMENTS, self::LANGUAGE_PLACEMENTS[0]);
    }

    public static function languageAlign(?string $align): string
    {
        return ComponentVariants::pick('x-ui.language-switcher', 'align', $align, self::LANGUAGE_ALIGNS, self::LANGUAGE_ALIGNS[0]);
    }
}

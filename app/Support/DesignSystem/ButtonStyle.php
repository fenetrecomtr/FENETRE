<?php

namespace App\Support\DesignSystem;

use LogicException;

/**
 * Düğme görünümünün tek sözleşmesi: varyant ve boyut listeleri, ortak sınıf bileşimi ve erişilebilir ad denetimi.
 *
 * `<x-ui.button>`, `<x-ui.floating.trigger>` (popover + dropdown) ve `<x-ui.overlay-trigger>` düğme görünümünü buradan okur;
 * yeni bir varyant ya da boyut yalnız bu sınıfa eklenir ve üç bileşende birlikte geçerli olur.
 */
final class ButtonStyle
{
    /** Geçerli görsel varyantlar; ilki varsayılandır. */
    public const VARIANTS = ['default', 'secondary', 'outline', 'ghost', 'destructive', 'link'];

    /** Geçerli boyutlar; `md` varsayılandır. */
    public const SIZES = ['sm', 'md', 'lg', 'icon', 'icon-sm', 'icon-lg'];

    /** Yalnız ikon taşıyan (kare) boyutlar: erişilebilir ad gerektirir. */
    public const ICON_SIZES = ['icon', 'icon-sm', 'icon-lg'];

    /** Düğme görünümünü veren sınıflar (CSS `ui-button`; `chrome` seçilemez kabuk, `press` basılı geri bildirimi). */
    public const CLASSES = 'ui-button chrome press';

    /** Düğmenin varyant ve boyut sözleşmesi (bilinmeyen değer davranışı: `ComponentVariants`). */
    public static function variants(): ComponentVariants
    {
        return new ComponentVariants('x-ui.button', self::VARIANTS, self::SIZES);
    }

    /** Varyantı doğrular; boş değer `default` olur. */
    public static function variant(?string $variant): string
    {
        return self::variants()->variant($variant);
    }

    /** Çıplak tetikleyiciyi (variant verilmemiş) korur, verilmişse doğrular. */
    public static function variantOrNull(?string $variant): ?string
    {
        return $variant === null ? null : self::variant($variant);
    }

    /** Boyutu doğrular; boş değer `md` olur. */
    public static function size(?string $size): string
    {
        return self::variants()->size($size);
    }

    /** Boyut yalnız ikon mu? */
    public static function isIconOnly(string $size): bool
    {
        return in_array($size, self::ICON_SIZES, true);
    }

    /**
     * Yalnız ikonlu düğmede erişilebilir ad (aria-label ya da görünür/ekran okuyucu metni) yoksa geliştirme ve test ortamında
     * hatayı raporlar; üretimde sessizdir (sayfa bozulmaz). Hata ayıklamada `storage/logs` ya da `Exceptions::fake()` ile görülür.
     *
     * @param  string  $component  Raporda görünen bileşen adı
     * @param  string  $size  Doğrulanmış boyut
     * @param  string|null  $name  aria-label değeri
     * @param  string|null  $text  Düğme içeriğinin düz metni (ikon dışı)
     */
    public static function requireAccessibleName(string $component, string $size, ?string $name, ?string $text = null): void
    {
        if (app()->isProduction()) {
            return;
        }

        $visible = trim((string) $text);

        // WCAG 2.5.3: görünür metni olan düğmenin erişilebilir adı görünür metni içermelidir (sesle denetim görünen metni söyler).
        if (! self::isIconOnly($size) && filled($name) && $visible !== '' && ! str_contains(mb_strtolower((string) $name), mb_strtolower($visible))) {
            report(new LogicException("{$component}: erişilebilir ad (\"{$name}\") görünür metni (\"{$visible}\") içermiyor (WCAG 2.5.3)."));

            return;
        }

        if (self::isIconOnly($size) && blank($name) && $visible === '') {
            report(new LogicException("{$component}: yalnız ikonlu düğmede erişilebilir ad yok; `label` (aria-label) ya da ekran okuyucu metni verin."));
        }
    }
}

<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Uygulama (PWA) ayarları: görünüm, renkler, kısayollar ve mağaza (TWA) bilgileri.
 *
 * Marka adı, site adı ve alan adı burada tutulmaz; GeneralSettings'ten okunur.
 * spatie/laravel-settings `@var` docblock'unu okur; dizi alanlarındaki iç tip (array<int, string>) yerleşik `string`
 * olduğundan cast'e dönüşmez ve alan yerel PHP tipi (array) üzerinden çalışır. Sınıf tipli iç tip yazılmaz (bkz. GeneralSettings).
 */
class PwaSettings extends Settings
{
    public const DISPLAY_MODES = ['standalone', 'minimal-ui'];

    public const TV_MODES = ['auto', 'on', 'off'];

    /** Yönetim paneli PWA'sı (manifest + service worker). */
    public bool $admin_enabled;

    /** Genel site PWA'sı. */
    public bool $site_enabled;

    /** Ana ekran etiketi; boşsa marka adı (en çok 12 karakter). */
    public ?string $short_name;

    public ?string $description;

    public string $display;

    /** Pencere denetimleri katmanı (masaüstü başlık çubuğu özelleştirme); varsayılan kapalı. */
    public bool $window_controls_overlay;

    public string $theme_color;

    public string $theme_color_dark;

    public string $background_color;

    /** İkon zemini; boşsa tema rengi. */
    public ?string $icon_background_color;

    /** Logo yokken ikonda görünen 1-2 harf; boşsa marka adının baş harfi. */
    public ?string $monogram_text;

    /** @var array<int, string> */
    public array $categories;

    /**
     * ShortcutCatalog anahtarları.
     *
     * @var array<int, string>
     */
    public array $shortcuts;

    public bool $ios_splash_enabled;

    public string $tv_mode;

    /** Android paket adı (TWA). */
    public ?string $twa_package_name;

    /**
     * Uygulama imzası SHA-256 parmak izleri (AA:BB:... biçiminde).
     *
     * @var array<int, string>
     */
    public array $twa_sha256_fingerprints;

    public static function group(): string
    {
        return 'pwa';
    }
}

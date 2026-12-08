<?php

namespace App\Site\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Genel site (CMS) ayarları. Marka adı, telefon, e-posta ve adres `GeneralSettings`'te tutulur (tek kaynak);
 * burada yalnız sitenin sunumuna ve içerik davranışına özgü değerler bulunur.
 *
 * Dizi alanlarında docblock tipi bilerek yazılmaz: spatie/laravel-settings iç tipleri cast sanar;
 * statik analiz için tipler `@phpstan-var` ile bildirilir (paket bunu okumaz).
 */
class SiteSettings extends Settings
{
    /** @phpstan-var array<string, string> Dil => varsayılan para birimi (`Currency` değeri). */
    public array $currency_by_locale;

    public bool $show_currency_switcher;

    public bool $show_period_switcher;

    /** @phpstan-var array<string, string> Dil => fiyat dipnotu (örn. vergi notu). */
    public array $price_note;

    // Tarayıcı/CDN önbelleği.
    public int $cache_max_age;

    public int $cache_swr;

    // Blog.
    public int $posts_per_page;

    public int $tag_min_posts_for_index;

    public bool $feed_full_content;

    /** @phpstan-var array{enabled: bool, text: array<string, string>, url: ?string, starts_at: ?string, ends_at: ?string, dismissible: bool} */
    public array $announcement;

    /** @phpstan-var array{label: array<string, string>, target: ?string} Üst bardaki birincil çağrı düğmesi. */
    public array $header_cta;

    public ?string $customer_area_url;

    /** @phpstan-var array<string, string> Dil => alt bilgi metni. */
    public array $footer_text;

    /** @phpstan-var array<string, string> Dil => telif metni (`%year%`, `%site_name%` yer tutucuları). */
    public array $copyright_text;

    /** @phpstan-var array<string, string|array{url?: string, icon?: string}> Ağ adı (`linkedin`, `x`...) => profil adresi; ikon seçildiyse `{url, icon}`. */
    public array $social_links;

    // Formlar ve güvenlik.
    /** @phpstan-var list<string> Form bildirimi alıcıları; boşsa `GeneralSettings.support_email`. */
    public array $contact_recipients;

    public bool $forms_captcha_enabled;

    public int $forms_retention_days;

    public int $forms_rate_limit;

    /** `off` | `banner`. */
    public string $consent_mode;

    /** @phpstan-var array<string, ?string> Şirket kimliği: unvan, temsilci, sicil/mersis/vergi no, vergi dairesi, KEP, ticaret sicil mahkemesi. */
    public array $legal_entity;

    /** `off` | `moderate`. */
    public string $speculation_rules;

    // Arama.
    /** @phpstan-var array<string, list<list<string>>> Dil => eş anlamlı gruplar. */
    public array $search_synonyms;

    /** @phpstan-var array<string, list<string>> Dil => yok sayılan sözcükler. */
    public array $search_stopwords;

    // Görseller.
    public int $image_quality;

    public bool $avif_enabled;

    public static function group(): string
    {
        return 'site';
    }
}

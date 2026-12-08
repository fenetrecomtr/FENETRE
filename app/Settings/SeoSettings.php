<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Site geneli SEO/GEO varsayılanları. Marka ve iletişim verisi GeneralSettings'te kalır; burada yalnızca
 * arama motoru ve yapay zekâ katmanına özgü değerler tutulur.
 *
 * Dizi alanlarında docblock tipi bilerek yazılmaz: spatie/laravel-settings iç tipleri cast sanar.
 */
class SeoSettings extends Settings
{
    // Başlık şablonları ve varsayılan metinler.
    public string $title_separator;

    /** Tür => {title, description} şablonları; boş tür site varsayılanına düşer (örn. "%title% %sep% %site_name%"). */
    public array $title_templates;

    /** Dil => varsayılan meta açıklama. */
    public array $default_description;

    public ?string $default_og_image;

    public string $default_robots;

    public bool $noindex_site;

    public ?string $theme_color;

    // Sosyal ve doğrulama.
    public ?string $twitter_site;

    public ?string $twitter_creator;

    public ?string $facebook_app_id;

    public ?string $google_site_verification;

    public ?string $bing_site_verification;

    public ?string $yandex_verification;

    public ?string $pinterest_verification;

    // Organizasyon / yapısal veri.
    public string $organization_type;

    public ?string $organization_legal_name;

    public ?string $organization_logo;

    public ?string $founding_date;

    public array $same_as;

    /** {street, postal_code, city, region, country} — LocalBusiness adresi. */
    public array $address;

    /** {lat, lng}. */
    public array $geo;

    public ?string $price_range;

    public array $area_served;

    // GEO: yapay zekâ tarayıcıları ve llms dosyaları.
    /** Belirteç => inherit|allow|disallow. */
    public array $ai_crawlers;

    public string $ai_crawler_default;

    /** Dil => llms.txt özet cümlesi. */
    public array $llms_summary;

    /** llms dosyalarına dahil edilen içerik kaynakları, sırasıyla. */
    public array $llms_include_sections;

    public array $robots_extra_sitemaps;

    // security.txt (RFC 9116) alanları.
    public array $security_contacts;

    public ?string $security_expires;

    public ?string $security_encryption;

    public ?string $security_acknowledgments;

    public ?string $security_policy;

    public ?string $security_hiring;

    public ?string $security_csaf;

    public array $security_preferred_languages;

    /** IndexNow bildirimi açık mı? */
    public bool $indexnow_enabled;

    /** IndexNow doğrulama anahtarı (8-128 alfanümerik); yalnız açılışta otomatik üretilir. */
    public ?string $indexnow_key;

    public static function group(): string
    {
        return 'seo';
    }
}

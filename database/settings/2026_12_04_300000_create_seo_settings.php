<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /** SEO/GEO ayarlarının başlangıç değerleri; marka metni içermez, kurulum sonrası panelden doldurulur. */
    public function up(): void
    {
        $defaults = [
            'title_separator' => '-',
            'title_templates' => [],
            'default_description' => [],
            'default_og_image' => null,
            'default_robots' => 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1',
            'noindex_site' => false,
            'theme_color' => null,
            'twitter_site' => null,
            'twitter_creator' => null,
            'facebook_app_id' => null,
            'google_site_verification' => null,
            'bing_site_verification' => null,
            'yandex_verification' => null,
            'pinterest_verification' => null,
            'organization_type' => 'Organization',
            'organization_legal_name' => null,
            'organization_logo' => null,
            'founding_date' => null,
            'same_as' => [],
            'address' => ['street' => '', 'postal_code' => '', 'city' => '', 'region' => '', 'country' => ''],
            'geo' => ['lat' => '', 'lng' => ''],
            'price_range' => null,
            'area_served' => [],
            'ai_crawlers' => [],
            'ai_crawler_default' => 'allow',
            'llms_summary' => [],
            'llms_include_sections' => ['plans', 'modules', 'site'],
            'robots_extra_sitemaps' => [],
            'security_contacts' => [],
            'security_expires' => null,
            'security_encryption' => null,
            'security_acknowledgments' => null,
            'security_policy' => null,
            'security_hiring' => null,
            'security_csaf' => null,
            'security_preferred_languages' => array_keys(config('locales.supported')),
        ];

        foreach ($defaults as $name => $value) {
            $this->migrator->add('seo.'.$name, $value);
        }
    }

    public function down(): void
    {
        // Grubun tüm kayıtları kaldırılır; yeniden migrate temiz başlar.
        DB::table('settings')->where('group', 'seo')->delete();
    }
};

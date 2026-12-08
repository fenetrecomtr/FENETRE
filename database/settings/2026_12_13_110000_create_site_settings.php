<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Genel site ayarlarının başlangıç değerleri. Marka, alan adı ve iletişim bilgisi içermez; kurulum
     * sonrası panelden doldurulur. Para birimi varsayılanları pazar eğilimidir ve ayardan değişir.
     */
    public function up(): void
    {
        $defaults = [
            'currency_by_locale' => ['tr' => 'TRY', 'en' => 'USD', 'de' => 'EUR', 'fr' => 'EUR', 'nl' => 'EUR'],
            'show_currency_switcher' => true,
            'show_period_switcher' => true,
            'price_note' => [],
            'cache_max_age' => 300,
            'cache_swr' => 86400,
            'posts_per_page' => 12,
            'tag_min_posts_for_index' => 3,
            'feed_full_content' => false,
            'announcement' => ['enabled' => false, 'text' => [], 'url' => null, 'starts_at' => null, 'ends_at' => null, 'dismissible' => true],
            'header_cta' => ['label' => [], 'target' => null],
            'customer_area_url' => null,
            'footer_text' => [],
            'copyright_text' => [],
            'social_links' => [],
            'contact_recipients' => [],
            'forms_captcha_enabled' => true,
            'forms_retention_days' => 365,
            'forms_rate_limit' => 5,
            'consent_mode' => 'off',
            'legal_entity' => [
                'company_name' => null, 'representative' => null, 'registry_number' => null, 'mersis_number' => null,
                'tax_number' => null, 'tax_office' => null, 'kep_address' => null, 'trade_registry_court' => null,
            ],
            'speculation_rules' => 'off',
            'search_synonyms' => [],
            'search_stopwords' => [],
            'image_quality' => 82,
            'avif_enabled' => true,
        ];

        foreach ($defaults as $key => $value) {
            $this->migrator->add("site.{$key}", $value);
        }
    }

    public function down(): void
    {
        // Grubun tüm kayıtları kaldırılır; yeniden migrate temiz başlar.
        DB::table('settings')->where('group', 'site')->delete();
    }
};

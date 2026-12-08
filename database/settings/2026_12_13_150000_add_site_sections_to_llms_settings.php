<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /** Genel site içerik kaynaklarını (sayfalar, blog, SSS) llms dosyalarının bölüm listesine ekler; mevcut seçim ve sıra korunur. */
    public function up(): void
    {
        $this->migrator->update('seo.llms_include_sections', function (array $sections): array {
            $wanted = ['pages', 'plans', 'modules', 'posts', 'faq', 'site'];
            $merged = array_values(array_intersect($wanted, [...$sections, 'pages', 'posts', 'faq']));

            return [...$merged, ...array_values(array_diff($sections, $wanted))];
        });
    }

    public function down(): void
    {
        $this->migrator->update('seo.llms_include_sections', fn (array $sections): array => array_values(array_diff($sections, ['pages', 'posts', 'faq'])));
    }
};

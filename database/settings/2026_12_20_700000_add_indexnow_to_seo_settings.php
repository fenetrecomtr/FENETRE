<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /** IndexNow: içerik yayımlanınca arama motorlarına bildirim. Varsayılan kapalıdır; anahtar ilk açılışta üretilir. */
    public function up(): void
    {
        $this->migrator->add('seo.indexnow_enabled', false);
        $this->migrator->add('seo.indexnow_key', null);
    }

    public function down(): void
    {
        $this->migrator->delete('seo.indexnow_enabled');
        $this->migrator->delete('seo.indexnow_key');
    }
};

<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /** Ana dil artık yalnız kurulum yapılandırmasından okunur; eşitlenmesi gereken ikinci kayıt kaldırılır. */
    public function up(): void
    {
        $this->migrator->deleteIfExists('general.default_locale');
    }

    public function down(): void
    {
        $this->migrator->add('general.default_locale', config('locales.default'));
    }
};

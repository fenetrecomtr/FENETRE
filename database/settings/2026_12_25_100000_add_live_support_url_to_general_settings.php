<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /** Canlı destek (sohbet) bağlantısını ilk kurulum değeriyle ekler; panelden değiştirilir, boş bırakılırsa iletişim sayfasında görünmez. */
    public function up(): void
    {
        $this->migrator->add('general.live_support_url', 'https://tawk.to/fenetre');
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('general.live_support_url');
    }
};

<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $defaults = [
            'admin_enabled' => true,
            'site_enabled' => true,
            'short_name' => null,
            'description' => null,
            'display' => 'standalone',
            'window_controls_overlay' => false,
            'theme_color' => '#000000',
            'theme_color_dark' => '#09090b',
            'background_color' => '#ffffff',
            'icon_background_color' => null,
            'monogram_text' => null,
            'categories' => ['business', 'productivity'],
            'shortcuts' => ['dashboard', 'customers'],
            'ios_splash_enabled' => false,
            'tv_mode' => 'auto',
            'twa_package_name' => null,
            'twa_sha256_fingerprints' => [],
        ];

        foreach ($defaults as $name => $value) {
            $this->migrator->add('pwa.'.$name, $value);
        }
    }

    public function down(): void
    {
        // Grubun tüm kayıtları kaldırılır; yeniden migrate temiz başlar.
        DB::table('settings')->where('group', 'pwa')->delete();
    }
};

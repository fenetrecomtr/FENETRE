<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** API işletme ayarları: hepsi null (= `config/api.php` ortam değeri geçerli) başlar; panel değeri geçersiz kılar. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['enabled', 'token_default_days', 'token_max_days', 'require_ip_allowlist', 'rate_limit_per_minute', 'webhooks_enabled', 'webhooks_max_endpoints'] as $key) {
            $this->migrator->add('api.'.$key, null);
        }
    }

    public function down(): void
    {
        // Grubun tüm kayıtları kaldırılır; yeniden migrate temiz başlar.
        DB::table('settings')->where('group', 'api')->delete();
    }
};

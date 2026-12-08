<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /** Lisans sunucusu iş kuralı ayarlarının ilk değerleri: hepsi boş = `config/licensing.php` sistem varsayılanları. */
    public function up(): void
    {
        $this->migrator->add('license_server.default_grace_days', null);
        $this->migrator->add('license_server.default_max_activations', null);
        $this->migrator->add('license_server.purchase_url', null);
        $this->migrator->add('license_server.download_link_ttl_minutes', null);
        $this->migrator->add('license_server.sharing_alert_threshold', null);
        $this->migrator->add('license_server.auto_suspend_on_sharing', null);
        $this->migrator->add('license_server.renewal_courtesy_days', null);
        $this->migrator->add('license_server.check_log_retention_days', null);
    }

    public function down(): void
    {
        // Grubun tüm kayıtları kaldırılır; yeniden migrate temiz başlar.
        DB::table('settings')->where('group', 'license_server')->delete();
    }
};

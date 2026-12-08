<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Bildirim genel ayarları: günlük özet varsayılan olarak kapalıdır (yönetici panelden açar). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('notifications.digest_enabled', false);
        $this->migrator->add('notifications.digest_send_at', '08:00');
    }

    public function down(): void
    {
        // Grubun tüm kayıtları kaldırılır; yeniden migrate temiz başlar.
        DB::table('settings')->where('group', 'notifications')->delete();
    }
};

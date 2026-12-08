<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Yönetim paneli adresi: panelden değiştirilebilir, varsayılanı `admin`. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('panel.path', 'admin');
    }

    public function down(): void
    {
        DB::table('settings')->where('group', 'panel')->delete();
    }
};

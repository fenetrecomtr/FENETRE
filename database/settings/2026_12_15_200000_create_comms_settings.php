<?php

use App\Settings\CommsSettings;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('comms.from_address', null);
        $this->migrator->add('comms.from_name', null);
        $this->migrator->add('comms.reply_to', null);
        $this->migrator->add('comms.sms_driver', 'fake');

        // Parola taşıyan profiller şifreli saklanır.
        foreach (CommsSettings::emptyProfiles() as $name => $profile) {
            $this->migrator->addEncrypted('comms.'.$name, $profile);
        }
    }

    public function down(): void
    {
        // Grubun tüm kayıtları kaldırılır; yeniden migrate temiz başlar.
        DB::table('settings')->where('group', 'comms')->delete();
    }
};

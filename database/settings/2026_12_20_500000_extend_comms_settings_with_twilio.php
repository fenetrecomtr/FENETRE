<?php

use App\Settings\CommsSettings;
use Spatie\LaravelSettings\Exceptions\SettingAlreadyExists;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * İkinci SMS sağlayıcısı (Twilio) ayarı: Auth Token içerdiğinden profil bütünüyle şifreli saklanır.
 * `create_comms_settings` artık tüm profilleri (twilio dahil) kurduğundan, taze kurulumda ayar zaten vardır;
 * bu göç yalnızca ayarı henüz içermeyen mevcut kurulumları tamamlar.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        try {
            $this->migrator->addEncrypted('comms.twilio', CommsSettings::emptyProfiles()['twilio']);
        } catch (SettingAlreadyExists) {
            // Ayar zaten kurulu: yapılacak bir şey yok.
        }
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('comms.twilio');
    }
};

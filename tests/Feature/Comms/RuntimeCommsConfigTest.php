<?php

use App\Services\Comms\Transport\SmsGatewayManager;
use App\Settings\CommsSettings;
use App\Support\Comms\RuntimeCommsConfig;
use Illuminate\Support\Facades\Cache;

/*
| Uzun ömürlü kuyruk işçisi, panelden değişen iletişim ayarlarını (parola döndürme) bir sonraki işte almalıdır.
*/

/** NetGSM profilini ayar tablosuna yazar. */
function storeNetgsm(string $password): void
{
    $settings = app(CommsSettings::class);
    $settings->netgsm = ['usercode' => 'kullanici', 'password' => $password, 'header' => 'BASLIK'];
    $settings->sms_driver = 'netgsm';
    $settings->save();
}

it('lets a long-running worker pick up credentials changed by another process', function () {
    storeNetgsm('eski-parola');

    // İşçi süreci: ayarları açılışta bir kez uygular.
    $worker = new RuntimeCommsConfig;
    $worker->ensureApplied();
    expect(config('comms.sms.netgsm.password'))->toBe('eski-parola');

    // Web süreci: parolayı döndürür ve yeni sürümü yayımlar.
    storeNetgsm('yeni-parola');
    app(RuntimeCommsConfig::class)->refresh();

    // İşçinin yapılandırma durumu hâlâ eskidir (ayrı süreç benzetimi).
    config(['comms.sms.netgsm.password' => 'eski-parola']);
    $worker->syncWithStore();

    expect(config('comms.sms.netgsm.password'))->toBe('yeni-parola');
});

it('does not reload settings while the stored version is unchanged', function () {
    storeNetgsm('ilk');
    $worker = new RuntimeCommsConfig;
    $worker->ensureApplied();

    config(['comms.sms.netgsm.password' => 'elle-degistirildi']);
    $worker->syncWithStore();

    expect(config('comms.sms.netgsm.password'))->toBe('elle-degistirildi');
});

it('drops cached gateways when the settings change so the next send uses the new credentials', function () {
    storeNetgsm('eski');
    $manager = app(SmsGatewayManager::class);
    $before = $manager->driver('netgsm');

    storeNetgsm('yeni');
    app(RuntimeCommsConfig::class)->refresh();

    expect(app(SmsGatewayManager::class)->driver('netgsm'))->not->toBe($before);
});

it('syncs settings before every queued job', function () {
    storeNetgsm('eski');
    $worker = app(RuntimeCommsConfig::class);
    $worker->ensureApplied();

    storeNetgsm('yeni');
    Cache::forever('comms.settings.version', 'baska-surec');

    // Eşzamanlı kuyruk da her işten önce `Queue::before` kancalarını çalıştırır.
    dispatch(fn () => null);

    expect(config('comms.sms.netgsm.password'))->toBe('yeni');
});

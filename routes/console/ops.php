<?php

use App\Models\Ops\HealthCheckResult;
use App\Support\Ops\DevProcesses;
use Illuminate\Support\Facades\Schedule;

/*
| Zamanlanmış görevler: operasyon (sağlık denetimi ve yedekleme).
| Saatler birbirini ezmeyecek şekilde dağıtılmıştır; her görev kendi içinde çakışmaz.
*/

// Sağlık denetimleri her dakika çalışır; bu çalıştırma aynı zamanda zamanlayıcının canlılık kanıtıdır.
Schedule::command('ops:health --scheduled --fail-on=never')->everyMinute()->withoutOverlapping()->runInBackground();

// Supervisor'suz barındırmada (cPanel) kuyruk işçisi zamanlayıcıdan çalışır: kuyruk boşalınca veya süre dolunca çıkar,
// bir sonraki dakikada yenisi başlar. `--timeout` her zaman `DB_QUEUE_RETRY_AFTER` değerinin altında kalır.
if (config('ops.deploy.scheduled_queue_worker')) {
    $mainQueues = implode(',', array_diff(config('ops.deploy.queues'), [config('ops.backup.queue.name')]));

    Schedule::command("queue:work database --queue={$mainQueues} --stop-when-empty --tries=3 --backoff=10,60 --max-time=50 --timeout=50")
        ->everyMinute()->withoutOverlapping()->runInBackground();
    // Yedek ve doğrulama işleri uzun sürdüğü için ayrı bağlantıda ve ayrı işçide çalışır.
    Schedule::command('queue:work '.config('ops.backup.queue.connection').' --queue='.config('ops.backup.queue.name').' --stop-when-empty --tries=1 --max-time=7000 --timeout=3600')
        ->everyMinute()->withoutOverlapping(120)->runInBackground();
}

// Süresi dolan sağlık denetimi sonuçları (varsayılan 14 gün) temizlenir.
Schedule::command('model:prune', ['--model' => [HealthCheckResult::class]])->dailyAt('03:40');

// Gece yedeği (veritabanı + dosyalar), ardından saklama politikasına göre eski yedeklerin temizliği.
Schedule::command('ops:backup --type=full --trigger=schedule')->dailyAt('02:10')->withoutOverlapping()->runInBackground();
Schedule::command('ops:backup:prune')->dailyAt('03:00')->withoutOverlapping();

// Haftalık geri yükleme doğrulaması: yedek, boş bir doğrulama veritabanına yüklenip sayımlarla sınanır.
Schedule::command('ops:backup:verify')->weeklyOn(0, '04:30')->withoutOverlapping()->runInBackground();

// Geliştirmede `composer dev`: kuyruk işçileri, zamanlayıcı ve gerçek zamanlı kanal Vite ve web sunucusuyla birlikte başlar.
DevProcesses::register();

<?php

namespace App\Support\Ops;

use Illuminate\Foundation\DevCommands;

/**
 * Geliştirmede `composer dev` (`php artisan dev`) ile birlikte başlayan süreçler.
 *
 * Çerçevenin varsayılanı yalnız `default` kuyruğunu dinleyen tek bir işçi ve web sunucusu ile Vite başlatır;
 * zamanlayıcı ve diğer kuyruklar çalışmadığı için iş bekleyip kalır. Burada canlıdaki Supervisor düzeni
 * (`deploy/supervisor`) yerel ortama yansıtılır: ana kuyruklar, izleme kuyrukları, uzun işler, zamanlayıcı ve
 * (gerçek zamanlı kanal açıksa) Reverb. Kuyruk adları `config/ops.php` ve `config/monitoring.php` içinden gelir.
 *
 * `queue:listen` kullanılır: her işte kod yeniden yüklendiği için geliştirmede işçiyi elle yeniden başlatmak gerekmez.
 */
final class DevProcesses
{
    /** İşçilerin bir işe tanıdığı en uzun süre (sn); canlıdaki değerle aynıdır. */
    private const JOB_TIMEOUT = 60;

    public static function register(): void
    {
        $mainQueues = implode(',', self::mainQueues());
        $monitoringQueues = implode(',', array_values((array) config('monitoring.queues')));

        DevCommands::artisan("queue:listen database --queue={$mainQueues} --tries=3 --timeout=".self::JOB_TIMEOUT, 'queue');
        DevCommands::artisan("queue:listen database --queue={$monitoringQueues} --tries=3 --timeout=".self::JOB_TIMEOUT, 'monitoring');
        DevCommands::artisan('queue:listen '.config('ops.backup.queue.connection').' --queue='.config('ops.backup.queue.name').' --tries=1 --timeout=3600', 'ops');
        DevCommands::artisan('schedule:work', 'schedule');

        if (config('broadcasting.default') === 'reverb') {
            DevCommands::artisan('reverb:start --host='.config('reverb.servers.reverb.host').' --port='.config('reverb.servers.reverb.port'), 'reverb');
        }
    }

    /**
     * Ana işçinin kuyrukları: operasyon kuyruğu listesinden izleme ve uzun iş kuyrukları çıkarılır.
     *
     * @return list<string>
     */
    private static function mainQueues(): array
    {
        $separate = [...array_values((array) config('monitoring.queues')), (string) config('ops.backup.queue.name')];

        return array_values(array_diff((array) config('ops.deploy.queues'), $separate));
    }
}

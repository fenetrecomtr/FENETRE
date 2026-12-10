<?php

namespace App\Services\Ops\Health;

use App\Models\Ops\HealthCheckResult;
use App\Services\Ops\Health\Checks\BackupCheck;
use App\Services\Ops\Health\Checks\CacheCheck;
use App\Services\Ops\Health\Checks\DatabaseCheck;
use App\Services\Ops\Health\Checks\DiskSpaceCheck;
use App\Services\Ops\Health\Checks\ErrorRateCheck;
use App\Services\Ops\Health\Checks\MailCheck;
use App\Services\Ops\Health\Checks\MigrationsCheck;
use App\Services\Ops\Health\Checks\QueueCheck;
use App\Services\Ops\Health\Checks\ReverbCheck;
use App\Services\Ops\Health\Checks\SchedulerCheck;
use App\Services\Ops\Health\Checks\SearchCheck;
use App\Services\Ops\Health\Checks\SigningKeyFilesCheck;
use App\Services\Ops\Health\Checks\SigningKeysCheck;
use App\Services\Ops\Health\Checks\StorageCheck;
use App\Support\Ops\ExceptionContextSanitizer;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tüm denetimleri sürelendirerek çalıştırır ve sonuçlarını `health_check_results` tablosuna yazar.
 *
 * Bir denetimin istisnası yalnız o denetimi `critical / check_failed` yapar, diğerlerini etkilemez (ham hata
 * günlüğe gider, sonuca girmez). Önceki sonuca göre durum değişimi `ops` günlüğüne yazılır; kötüleşme bildirilir.
 */
class HealthRunner
{
    /** @var list<class-string<HealthCheck>> Çalıştırma sırası = sayfadaki kart sırası. */
    public const CHECKS = [
        DatabaseCheck::class,
        MigrationsCheck::class,
        QueueCheck::class,
        SchedulerCheck::class,
        CacheCheck::class,
        StorageCheck::class,
        DiskSpaceCheck::class,
        ReverbCheck::class,
        SearchCheck::class,
        MailCheck::class,
        SigningKeysCheck::class,
        SigningKeyFilesCheck::class,
        BackupCheck::class,
        ErrorRateCheck::class,
    ];

    public function __construct(
        private readonly Container $container,
        private readonly HealthAlertNotifier $notifier,
    ) {}

    /**
     * Denetimleri çalıştırır ve kaydeder.
     *
     * @param  HealthCheckKey|null  $only  Verilirse yalnız o denetim çalışır
     * @return Collection<string, HealthCheckResult> Denetim anahtarı => yazılan sonuç
     */
    public function run(?HealthCheckKey $only = null): Collection
    {
        $results = new Collection;

        foreach ($this->checks() as $check) {
            if ($only !== null && $check->key() !== $only) {
                continue;
            }

            $results->put($check->key()->value, $this->record($check));
        }

        return $results;
    }

    /**
     * Her denetimin en son kaydı (hiç çalışmamış denetim listede yoktur).
     *
     * @return Collection<string, HealthCheckResult>
     */
    public function latest(): Collection
    {
        $table = (new HealthCheckResult)->getTable();

        // Türetilmiş tabloyla birleştirme: `IN (alt sorgu)` biçimine göre büyük tabloda çok daha hızlı çalışır.
        return HealthCheckResult::query()
            ->joinSub(HealthCheckResult::query()->selectRaw('MAX(id) AS latest_id')->groupBy('check_key'), 'latest', 'latest.latest_id', '=', $table.'.id')
            ->select($table.'.*')
            ->get()
            ->keyBy(fn (HealthCheckResult $result): string => $result->check_key->value);
    }

    /**
     * Sonuç kümesinin özeti.
     *
     * @param  Collection<string, HealthCheckResult>  $results
     */
    public function summarize(Collection $results): HealthSummary
    {
        return HealthSummary::fromStatuses($results->map(fn (HealthCheckResult $result): HealthStatus => $result->status));
    }

    /** @return list<HealthCheck> */
    public function checks(): array
    {
        return array_map(fn (string $class): HealthCheck => $this->container->make($class), self::CHECKS);
    }

    private function record(HealthCheck $check): HealthCheckResult
    {
        $started = hrtime(true);

        try {
            $outcome = $check->run();
        } catch (Throwable $exception) {
            Log::warning('ops.health_check_failed', ['check' => $check->key()->value, 'exception' => $exception::class, 'message' => ExceptionContextSanitizer::sanitize($exception->getMessage(), (string) config('ops.logging.mask'))]);
            $outcome = HealthResult::critical('check_failed');
        }

        $previous = HealthCheckResult::query()->where('check_key', $check->key())->latest('id')->first();

        $result = HealthCheckResult::query()->create([
            'check_key' => $check->key(),
            'status' => $outcome->status,
            'message_code' => $outcome->messageCode,
            'metrics' => $outcome->metrics === [] ? null : $outcome->metrics,
            'duration_ms' => (int) round((hrtime(true) - $started) / 1_000_000),
            'checked_at' => now(),
        ]);

        $this->handleTransition($previous, $result);

        return $result;
    }

    private function handleTransition(?HealthCheckResult $previous, HealthCheckResult $current): void
    {
        $before = $previous?->status;

        if ($before === $current->status) {
            // Durum aynı ama önceki kötüleşme bildirilememişse yeniden denenir.
            $this->notifier->retryUndelivered($current);

            return;
        }

        $this->notifier->forgetUndelivered($current);

        activity('ops')
            ->event('health_status_changed')
            ->withProperties(['check' => $current->check_key->value, 'from' => $before?->value, 'to' => $current->status->value, 'code' => $current->message_code])
            ->log('health_status_changed');

        if ($current->status->isDegraded() && $current->status->severity() > ($before?->severity() ?? 0)) {
            $this->notifier->notify($current);
        }
    }
}

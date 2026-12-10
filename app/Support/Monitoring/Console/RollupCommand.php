<?php

namespace App\Support\Monitoring\Console;

use App\Services\Monitoring\Rollup\RollupService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

/**
 * `monitoring:rollup`: ham sonuçları saatlik, saatlikleri günlük özetlere dönüştürür.
 * Seçenek verilmezse bir önceki tam saat ve ondan bir önceki saat (geç yazılan sonuçların telafisi) özetlenir; `--day` önceki günü özetler.
 */
class RollupCommand extends Command
{
    protected $signature = 'monitoring:rollup
        {--hour= : Özetlenecek saat (ör. 2026-12-03T14); varsayılan: bir önceki tam saat}
        {--day= : Özetlenecek gün (ör. 2026-12-02); belirtilmeden verilirse dün}
        {--backfill= : Son N günü saat saat yeniden hesapla}';

    protected $description = 'Denetim sonuçlarını saatlik/günlük özetlere dönüştürür (idempotent)';

    public function handle(RollupService $rollups): int
    {
        try {
            if ($this->option('backfill') !== null) {
                $written = $rollups->backfill(now()->subDays((int) $this->option('backfill')), now());
            } elseif ($this->input->hasParameterOption('--day')) {
                $day = $this->option('day') !== null ? CarbonImmutable::parse((string) $this->option('day')) : now()->subDay()->toImmutable();
                $written = $rollups->rollDay($day);
            } else {
                $hour = $this->option('hour') !== null ? CarbonImmutable::parse((string) $this->option('hour')) : now()->subHour()->toImmutable();
                $written = $rollups->rollHour($hour);

                // Varsayılan turda bir önceki saat de yeniden hesaplanır: geç tamamlanan işlerin sonuçları telafi edilir.
                if ($this->option('hour') === null) {
                    $written += $rollups->rollHour($hour->subHour());
                }
            }
        } catch (Throwable $exception) {
            // Zamanlanmış çalışmada yalnız konsol çıktısı kaybolur: hata günlüğe/izlemeye de raporlanır.
            report($exception);
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("{$written} özet satırı yazıldı.");

        return self::SUCCESS;
    }
}

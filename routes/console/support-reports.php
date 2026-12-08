<?php

use App\Services\Support\Portal\AccessTokenService;
use App\Services\Support\Reports\DailyStatsAggregator;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| Zamanlanmış görevler: destek raporları ve portal bakımı.
*/

Artisan::command('support:aggregate-stats {--from= : İlk gün (YYYY-MM-DD; varsayılan dün)} {--to= : Son gün (varsayılan bugün)}', function (DailyStatsAggregator $aggregator): int {
    $from = $this->option('from') ? CarbonImmutable::parse((string) $this->option('from')) : CarbonImmutable::yesterday();
    $to = $this->option('to') ? CarbonImmutable::parse((string) $this->option('to')) : CarbonImmutable::today();

    $this->info(__('support_portal.reports.commands.aggregated', ['days' => $aggregator->aggregate($from, $to)]));

    return Command::SUCCESS;
})->purpose('Günlük destek özet istatistiklerini (support_daily_stats) hesaplar; yeniden çalıştırmak güvenlidir');

Artisan::command('support:prune-access-tokens', function (AccessTokenService $tokens): int {
    $this->info(__('support_portal.reports.commands.pruned', ['count' => $tokens->pruneExpired()]));

    return Command::SUCCESS;
})->purpose('Süresi dolmuş ya da iptal edilmiş müşteri takip jetonlarını siler');

// Dün kesinleşir; bugün yarım olduğundan özet saatte bir yeniden hesaplanır.
Schedule::command('support:aggregate-stats')->hourly()->withoutOverlapping();
Schedule::command('support:prune-access-tokens')->dailyAt('03:45')->withoutOverlapping();

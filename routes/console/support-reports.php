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

Artisan::command('support:aggregate-stats {--from= : İlk gün (YYYY-MM-DD; varsayılan dün)} {--to= : Son gün (varsayılan bugün)} {--settle : İlk günü `support.reports.settle_days` kadar geriye al (vadesi sonradan dolan SLA kayıtları için)}', function (DailyStatsAggregator $aggregator): int {
    $fromOption = $this->option('from');
    $toOption = $this->option('to');
    $from = match (true) {
        is_string($fromOption) && $fromOption !== '' => CarbonImmutable::parse($fromOption),
        (bool) $this->option('settle') => CarbonImmutable::today()->subDays((int) config('support.reports.settle_days')),
        default => CarbonImmutable::yesterday(),
    };
    $to = is_string($toOption) && $toOption !== '' ? CarbonImmutable::parse($toOption) : CarbonImmutable::today();

    $this->info(__('support_portal.reports.commands.aggregated', ['days' => $aggregator->aggregate($from, $to)]));

    return Command::SUCCESS;
})->purpose('Günlük destek özet istatistiklerini (support_daily_stats) hesaplar; yeniden çalıştırmak güvenlidir');

Artisan::command('support:prune-access-tokens', function (AccessTokenService $tokens): int {
    $this->info(trans_choice('support_portal.reports.commands.pruned', $tokens->pruneExpired()));

    return Command::SUCCESS;
})->purpose('Süresi dolmuş ya da iptal edilmiş müşteri takip jetonlarını siler');

// Dün kesinleşir; bugün yarım olduğundan özet saatte bir yeniden hesaplanır.
Schedule::command('support:aggregate-stats')->hourly()->withoutOverlapping();
// Vadesi sonradan dolan talepler geçmiş günlerin SLA sayaçlarını değiştirir; günde bir geniş pencere yeniden hesaplanır.
Schedule::command('support:aggregate-stats --settle')->dailyAt('04:15')->withoutOverlapping();
Schedule::command('support:prune-access-tokens')->dailyAt('03:45')->withoutOverlapping();

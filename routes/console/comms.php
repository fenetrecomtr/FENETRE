<?php

use App\Services\Comms\Digest\DigestSender;
use App\Services\Comms\Dns\DnsCheckItem;
use App\Services\Comms\Dns\MailDnsChecker;
use App\Services\Comms\Mail\InboundMailPoller;
use App\Services\Comms\MessagePruner;
use App\Services\Comms\Sms\SmsReportPoller;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| Zamanlanmış görevler: comms (geri dönüş kutusu, SMS teslim raporları, e-posta DNS sağlığı).
*/

Artisan::command('comms:poll-inbound {--limit=50 : Tek turda okunacak en fazla ileti}', function (InboundMailPoller $poller): int {
    $result = $poller->poll(max((int) $this->option('limit'), 1));

    if ($result === null) {
        $this->components->warn(__('comms_channels.commands.inbound_not_configured'));

        return Command::SUCCESS;
    }

    $this->components->info(__('comms_channels.commands.inbound_done', $result));

    return Command::SUCCESS;
})->purpose('Geri dönüş (bounce) kutusunu okuyup teslim durumlarını işler');

Artisan::command('sms:poll-reports', function (SmsReportPoller $poller): int {
    $this->components->info(__('comms_channels.commands.sms_reports_done', $poller->poll()));

    return Command::SUCCESS;
})->purpose('Rapor çeken SMS sağlayıcılarının teslim durumlarını günceller');

Artisan::command('mail:check-dns {domain? : Denetlenecek alan adı (varsayılan gönderen alan adı)}', function (MailDnsChecker $checker): int {
    $domain = $this->argument('domain');
    $items = $checker->check(is_string($domain) ? $domain : null);

    $this->table(
        [__('comms_channels.commands.dns_check'), __('comms_channels.commands.dns_status'), __('comms_channels.commands.dns_host'), __('comms_channels.commands.dns_message')],
        array_map(fn (DnsCheckItem $item): array => [strtoupper($item->check), $item->status, $item->host, $item->message()], $items),
    );

    return MailDnsChecker::healthy($items) ? Command::SUCCESS : Command::FAILURE;
})->purpose('SPF, DKIM ve DMARC kayıtlarını denetler');

Artisan::command('comms:prune', function (MessagePruner $pruner): int {
    $this->components->info(__('comms_channels.commands.prune_done', $pruner->prune()));

    return Command::SUCCESS;
})->purpose('Gönderim günlüğünün saklama süresi dolan gövde ve kayıtlarını temizler');

Artisan::command('notifications:send-digests', function (DigestSender $digests): int {
    $this->components->info(trans_choice('comms_channels.commands.digests_done', $digests->sendDue()));

    return Command::SUCCESS;
})->purpose('Günlük özet e-postasını, ayarlı saat geçtiyse bir kez gönderir');

Schedule::command('notifications:send-digests')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('comms:prune')->dailyAt('03:10')->withoutOverlapping();
Schedule::command('comms:poll-inbound')->everyFiveMinutes()->withoutOverlapping()->runInBackground();
Schedule::command('sms:poll-reports')->everyFiveMinutes()->withoutOverlapping()->runInBackground();
Schedule::command('mail:check-dns')->daily()->withoutOverlapping();

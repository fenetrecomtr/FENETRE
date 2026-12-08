<?php

use App\Enums\Support\MailboxDriver;
use App\Jobs\Support\PollMailbox;
use App\Models\Support\SupportMailbox;
use App\Services\Support\Inbound\MailboxPoller;
use App\Services\Support\Sla\SlaSweeper;
use App\Services\Support\TicketAutomation;
use App\Services\Support\TicketPrivacyService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| Zamanlanmış görevler: destek.
*/

Artisan::command('support:sla-sweep', function (SlaSweeper $sweeper): int {
    $stats = $sweeper->sweep();

    $this->info(__('support.commands.sla_sweep', $stats));

    return Command::SUCCESS;
})->purpose('Destek taleplerinde SLA uyarı ve ihlallerini işaretler');

Artisan::command('support:automate', function (TicketAutomation $automation): int {
    $stats = $automation->run();

    $this->info(__('support.commands.automate', $stats));

    return Command::SUCCESS;
})->purpose('Çözülmüş talepleri kapatır, bekleyen talepleri hatırlatır ve çözer');

Artisan::command('support:poll-mailboxes {--sync : Kuyruğa atmadan bu işlemde yokla}', function (MailboxPoller $poller): int {
    if (! config('support.inbound.imap_enabled')) {
        $this->warn(__('support_inbound.commands.imap_disabled'));

        return Command::SUCCESS;
    }

    if ($this->option('sync')) {
        $this->info(__('support_inbound.commands.polled', ['count' => $poller->pollAll()]));

        return Command::SUCCESS;
    }

    $mailboxIds = SupportMailbox::query()->where('is_active', true)->where('driver', MailboxDriver::Imap->value)->pluck('id');
    $mailboxIds->each(fn (int $id) => PollMailbox::dispatch($id));

    $this->info(__('support_inbound.commands.queued', ['count' => $mailboxIds->count()]));

    return Command::SUCCESS;
})->purpose('Etkin IMAP posta kutularını yoklar ve gelen e-postaları taleplere çevirir');

Artisan::command('support:prune', function (TicketPrivacyService $privacy): int {
    $stats = $privacy->prune();

    $this->info(__('support.commands.prune', $stats));

    return Command::SUCCESS;
})->purpose('Saklama süresi dolan talepleri anonimleştirir ve eski ham e-posta dosyalarını siler');

Schedule::command('support:sla-sweep')->everyMinute()->withoutOverlapping();
Schedule::command('support:automate')->hourly()->withoutOverlapping();
Schedule::command('support:poll-mailboxes')->everyMinute()->withoutOverlapping();
Schedule::command('support:prune')->dailyAt('03:30')->withoutOverlapping();

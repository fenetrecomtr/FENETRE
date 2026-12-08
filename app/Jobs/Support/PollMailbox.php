<?php

namespace App\Jobs\Support;

use App\Models\Support\SupportMailbox;
use App\Services\Support\Inbound\MailboxPoller;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Tek posta kutusunu yoklar (kutu başına kilit `MailboxPoller` içindedir, çakışan işler atlanır). */
class PollMailbox implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public readonly int $mailboxId)
    {
        $this->onQueue('default');
    }

    public function handle(MailboxPoller $poller): void
    {
        $mailbox = SupportMailbox::query()->where('is_active', true)->find($this->mailboxId);

        if ($mailbox !== null) {
            $poller->poll($mailbox);
        }
    }
}

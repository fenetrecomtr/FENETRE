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

    /** Ana kuyruğun `retry_after` değerinin (90 sn) en az 30 sn altında kalmalıdır; aksi halde iş bitmeden ikinci işçi alır. */
    public int $timeout = 60;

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

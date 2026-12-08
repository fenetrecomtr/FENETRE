<?php

namespace App\Jobs\Comms;

use App\Services\Comms\Mail\MailEvent;
use App\Services\Comms\Mail\MailEventProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Doğrulanmış e-posta sağlayıcı olaylarını `webhooks` kuyruğunda mesaj durumuna işler (idempotent; tekrar çalışması zararsızdır). */
class ProcessMailEventsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 900];

    /** @param  list<MailEvent>  $events */
    public function __construct(public readonly string $source, public readonly array $events)
    {
        $this->onQueue((string) config('comms.queues.webhooks'));
    }

    public function handle(MailEventProcessor $processor): void
    {
        $processor->process($this->source, $this->events);
    }
}

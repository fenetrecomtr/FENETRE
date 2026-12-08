<?php

namespace App\Jobs\Support;

use App\Models\Support\SupportMailbox;
use App\Services\Support\Inbound\InboundEmailProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/**
 * Webhook ile gelen ham iletiyi işler. İleti, denetleyicide özel diske (`support_raw`) konmuştur; iş yalnız yolu taşır
 * (kuyruk yükü şişmez). İşleme hattı iletiyi kendi kalıcı kopyasıyla saklar, bu yüzden hazırlık kopyası silinir.
 * `InboundEmailProcessor` hiçbir hatayı dışarı fırlatmaz; yinelenen ileti `Message-ID` ile elenir (yeniden deneme güvenli).
 */
class ProcessInboundEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public readonly int $mailboxId, public readonly string $rawPath)
    {
        $this->onQueue('default');
    }

    public function handle(InboundEmailProcessor $processor): void
    {
        $disk = Storage::disk((string) config('support.raw_disk'));
        $mailbox = SupportMailbox::query()->find($this->mailboxId);

        if ($mailbox === null || ! $disk->exists($this->rawPath)) {
            return;
        }

        $processor->process($mailbox, (string) $disk->get($this->rawPath), 'webhook');
        $disk->delete($this->rawPath);
    }
}

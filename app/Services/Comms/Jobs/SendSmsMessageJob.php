<?php

namespace App\Services\Comms\Jobs;

use App\Models\Comms\OutboundMessage;
use App\Services\Comms\DeliveryOutcome;
use App\Services\Comms\MessageDelivery;
use DateTimeInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;
use Throwable;

/** Kuyruktaki SMS kaydını gönderir; davranış e-posta işiyle aynıdır (kayıt tabanlı, kademeli bekleme). */
class SendSmsMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 0;

    /** Taşıyıcı dışı beklenmeyen istisnada (örn. veritabanı) sonsuz sıkı döngüyü önler: 3 istisnadan sonra iş başarısız olur. */
    public int $maxExceptions = 3;

    /** Kayıt saklama temizliğiyle silindiyse iş sessizce düşer (zehirli mesaj kuyrukta dönmez). */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public readonly OutboundMessage $message) {}

    /** @return list<object> */
    public function middleware(): array
    {
        return [new RateLimited('comms-sms')];
    }

    /** @return list<int> Beklenmeyen istisnalardan sonra yeniden deneme bekleme süreleri (saniye) */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function retryUntil(): DateTimeInterface
    {
        return now()->addHours(12);
    }

    public function handle(MessageDelivery $delivery): void
    {
        $outcome = $delivery->deliverSms($this->message);

        if ($outcome === DeliveryOutcome::Retry) {
            $this->release($this->delay());
        }
    }

    public function failed(Throwable $exception): void
    {
        app(MessageDelivery::class)->markFailed($this->message, $exception::class);
    }

    private function delay(): int
    {
        $backoff = (array) config('comms.delivery.backoff');
        $index = min(max($this->message->attempts - 1, 0), count($backoff) - 1);

        return (int) $backoff[$index];
    }
}

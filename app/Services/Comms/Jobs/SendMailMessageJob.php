<?php

namespace App\Services\Comms\Jobs;

use App\Models\Comms\OutboundMessage;
use App\Services\Comms\DeliveryOutcome;
use App\Services\Comms\MessageDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Kuyruktaki e-posta kaydını gönderir. İçerik kuyruk yükünde değil veritabanındaki kayıttadır (iş yalnız kayıt kimliğini taşır).
 * Geçici hatada kayıt "yeniden denenecek" olur ve iş kademeli bekleme ile geri bırakılır; sınır aşımında mesaj başarısız sayılır.
 */
class SendMailMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Deneme sınırını iş değil mesaj kaydı (`attempts`, `comms.delivery.tries`) sayar. İşe zaman sınırı (`retryUntil`) konmaz:
     * işçi uzun süre durursa kuyruğa girişten sayılan süre dolar ve hiç denenmemiş mesajlar sessizce başarısız olurdu.
     */
    public int $tries = 0;

    /** Taşıyıcı dışı beklenmeyen istisnada (örn. veritabanı) sonsuz sıkı döngüyü önler: 3 istisnadan sonra iş başarısız olur. */
    public int $maxExceptions = 3;

    /** Kayıt saklama temizliğiyle silindiyse iş sessizce düşer (zehirli mesaj kuyrukta dönmez). */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public readonly OutboundMessage $message) {}

    /** @return list<object> */
    public function middleware(): array
    {
        return [new RateLimited('comms-mail')];
    }

    /** @return list<int> Beklenmeyen istisnalardan sonra yeniden deneme bekleme süreleri (saniye) */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(MessageDelivery $delivery): void
    {
        $outcome = $delivery->deliverMail($this->message);

        if ($outcome === DeliveryOutcome::Retry) {
            $this->release($this->delay());
        }
    }

    /** Beklenmeyen istisnada (taşıyıcı dışı) mesaj kaydını başarısız işaretler. */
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

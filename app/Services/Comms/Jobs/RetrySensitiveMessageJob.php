<?php

namespace App\Services\Comms\Jobs;

use App\Enums\Comms\MessageChannel;
use App\Models\Comms\OutboundMessage;
use App\Services\Comms\DeliveryOutcome;
use App\Services\Comms\MessageDelivery;
use App\Services\Comms\Transport\MailEnvelope;
use App\Services\Comms\Transport\SmsMessage;
use DateTimeInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Tek kullanımlık bağlantı taşıyan iletinin (parola sıfırlama, davet, kilit açma) geçici hata sonrası yeniden denemesi.
 *
 * İlk deneme istek içinde yapılır ve çoğunlukla başarır. Geçici bir SMTP/SMS hatasında kullanıcı bağlantıyı yine de
 * almalıdır; bu yüzden gerçek içerik (bağlantı dahil) bu işin yükünde taşınır. Yük SIRLARI korumak için iki önlemle sınırlanır:
 * kuyruk yükü uygulama anahtarıyla ŞİFRELENİR (`ShouldBeEncrypted`; `jobs` tablosunda düz metin kalmaz) ve iş en çok
 * `LIFETIME_MINUTES` dakika yaşar; süre dolunca mesaj başarısız işaretlenir ve bağlantının zaten geçersiz kalmış olması beklenir.
 * Gönderim günlüğüne bağlantı hâlâ yazılmaz.
 */
class RetrySensitiveMessageJob implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** İşin ve dolayısıyla yükteki bağlantının en uzun yaşam süresi (dakika). */
    public const LIFETIME_MINUTES = 15;

    /** Deneme sınırını süre belirler; sayaç sınırı yok. */
    public int $tries = 0;

    /** Taşıyıcı dışı beklenmeyen istisnalarda sonsuz sıkı döngüyü önler. */
    public int $maxExceptions = 3;

    /** Kayıt saklama temizliğiyle silindiyse iş sessizce düşer. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public readonly OutboundMessage $message,
        private readonly MailEnvelope|SmsMessage $content,
    ) {}

    /** @return list<int> Yeniden deneme bekleme süreleri (saniye) */
    public function backoff(): array
    {
        return [20, 60, 180, 420];
    }

    public function retryUntil(): DateTimeInterface
    {
        return now()->addMinutes(self::LIFETIME_MINUTES);
    }

    public function handle(MessageDelivery $delivery): void
    {
        $outcome = $this->message->channel === MessageChannel::Sms && $this->content instanceof SmsMessage
            ? $delivery->deliverSms($this->message, $this->content)
            : $delivery->deliverMail($this->message, $this->content instanceof MailEnvelope ? $this->content : null);

        if ($outcome === DeliveryOutcome::Retry) {
            $this->release($this->backoff()[min($this->attempts() - 1, count($this->backoff()) - 1)] ?? 60);
        }
    }

    /** Süre ya da istisna nedeniyle vazgeçildi: mesaj başarısız işaretlenir. */
    public function failed(Throwable $exception): void
    {
        app(MessageDelivery::class)->markFailed($this->message, $exception::class);
    }
}

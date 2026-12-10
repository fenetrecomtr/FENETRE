<?php

namespace App\Services\Webhooks;

use App\Enums\Comms\NotificationEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Bildirim kataloğundaki bir olayı, webhook olay türü karşılığı varsa abone uçlara iletir.
 *
 * Alan kodu webhook'u bilmez: lisans, ödeme, abonelik, fatura ve destek sinyalleri zaten `NotificationDispatcher`
 * üzerinden akar; dağıtıcı her olayı buraya da verir. Böylece tek bir yerden, her alan olayı için tetikleme sağlanır.
 *
 * Yük asgari tutulur: konu kaydının dış kimliği (`public_id`, iç `id` ASLA) ve şablon değişkenlerinden yalnız kişisel
 * veri / sır içermeyen alanlar gider (müşteri adı, kişi, e-posta, telefon, belirteç, anahtar, bağlantı alanları elenir).
 * Aynı tekilleştirme anahtarlı olay ikinci kez iletilmez. Webhook hattındaki bir sorun asıl iş akışını bozmaz.
 */
class WebhookRelay
{
    /** Yükten her zaman çıkarılan değişken ön ekleri (kişi/kimlik verisi). */
    private const DENIED_PREFIXES = ['customer.', 'contact.', 'user.', 'recipient.', 'token.', 'key.', 'actor.'];

    /** Anahtar adında geçtiğinde değişkeni eleyen sözcükler (kişisel veri, sır, bağlantı). */
    private const DENIED_WORDS = ['email', 'phone', 'secret', 'password', 'hint', 'url', 'link', 'token', 'address', 'ip'];

    /** Aynı olayın tekrar iletilmemesi için tekilleştirme anahtarının hatırlanma süresi (gün). */
    private const MEMORY_DAYS = 45;

    public function __construct(private readonly WebhookDispatcher $dispatcher) {}

    /**
     * @param  array<string, mixed>  $context  `NotificationDispatcher::dispatch` bağlamı
     * @return int Oluşturulan teslimat sayısı (olayın webhook karşılığı yoksa ya da tekrarsa 0)
     */
    public function relay(NotificationEvent $event, array $context): int
    {
        $type = WebhookEventType::fromNotificationEvent($event);

        if ($type === null) {
            return 0;
        }

        $dedupeKey = isset($context['dedupe']) ? 'webhook:relay:'.hash('sha256', $event->value.'|'.$context['dedupe']) : null;

        try {
            if ($dedupeKey !== null && ! Cache::add($dedupeKey, true, now()->addDays(self::MEMORY_DAYS))) {
                return 0;
            }

            return $this->dispatcher->dispatch($type, $this->payload($context));
        } catch (Throwable $exception) {
            // Gönderim başarısızsa tekilleştirme anahtarı geri alınır; aksi halde olay 45 gün boyunca bastırılırdı.
            if ($dedupeKey !== null) {
                Cache::forget($dedupeKey);
            }

            Log::warning('webhooks.relay_failed', ['event' => $event->value, 'exception' => $exception::class]);

            return 0;
        }
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function payload(array $context): array
    {
        $payload = [];
        $subject = $context['subject'] ?? null;

        if ($subject instanceof Model) {
            $payload['subject'] = array_filter(['type' => class_basename($subject), 'id' => $subject->getAttribute('public_id')], filled(...));
        }

        $attributes = [];

        foreach ((array) ($context['data'] ?? []) as $key => $value) {
            if (is_scalar($value) && $value !== '' && $this->exportable((string) $key)) {
                $attributes[(string) $key] = $value;
            }
        }

        return $payload + ($attributes === [] ? [] : ['attributes' => Arr::undot($attributes)]);
    }

    private function exportable(string $key): bool
    {
        $key = strtolower($key);

        foreach (self::DENIED_PREFIXES as $prefix) {
            if (str_starts_with($key, $prefix)) {
                return false;
            }
        }

        foreach (preg_split('/[._-]/', $key) ?: [] as $word) {
            if (in_array($word, self::DENIED_WORDS, true)) {
                return false;
            }
        }

        return true;
    }
}

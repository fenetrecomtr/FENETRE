<?php

namespace App\Services\Webhooks;

use App\Models\Api\WebhookDelivery;
use App\Models\Api\WebhookEndpoint;
use App\Services\Api\ApiOptions;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Tek bir webhook teslimat denemesini yapar.
 *
 * Akış: SSRF doğrulaması (çözülen IP'ye bağlanılır) -> imzala -> POST (yönlendirme takibi YOK, zaman aşımı ayarlı)
 * -> sonuç. 2xx başarıdır. Başarısızlıkta üstel geri çekilme listesine göre yeniden denenir (kuyruğa gecikmeli yeni iş);
 * deneme hakkı bitince teslimat `failed` olur. Her başarısız deneme ucun ardışık hata sayacını artırır; eşik aşılınca uç
 * otomatik pasifleşir (devre kesici) ve yöneticilere bildirim gider. Yanıt gövdesinin yalnız ilk 2 KB'ı saklanır.
 */
class DeliverWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Saklanan yanıt gövdesi üst sınırı (bayt). */
    private const RESPONSE_BODY_LIMIT = 2048;

    /** Saklanan hata metni üst sınırı. */
    private const ERROR_LIMIT = 300;

    /** Yeniden deneme planı bu işin dışında yönetilir; kuyruk kendi deneme sayacıyla çakışmasın. */
    public int $tries = 1;

    public function __construct(public readonly int $deliveryId) {}

    /**
     * Aynı teslimat için aynı anda tek iş çalışır: kurtarma taraması kuyruk birikmişken ikinci bir iş açsa da yinelenen iş
     * beklemeden düşer (çift POST, kayıp `attempt` güncellemesi ve yeniden deneme zincirinin ikiye ayrılması olmaz).
     *
     * @return list<object>
     */
    public function middleware(): array
    {
        return [(new WithoutOverlapping((string) $this->deliveryId))->dontRelease()->expireAfter(180)];
    }

    public function handle(WebhookUrlGuard $guard, WebhookSigner $signer, EndpointDisabledNotifier $notifier): void
    {
        $delivery = WebhookDelivery::query()->with('endpoint')->find($this->deliveryId);

        if (! $delivery instanceof WebhookDelivery || $delivery->isTerminal()) {
            return;
        }

        // Zamanı gelmemiş yeniden deneme (kurtarma işi gecikmeli asıl işi geçtiyse): asıl iş zamanında çalışır.
        if ($delivery->next_attempt_at !== null && $delivery->next_attempt_at->isFuture()) {
            return;
        }

        $endpoint = $delivery->endpoint;

        if ($endpoint->trashed() || ! $endpoint->is_active || $delivery->payload === null) {
            $this->finish($delivery, WebhookDelivery::STATUS_ABANDONED, error: 'endpoint_inactive');

            return;
        }

        $delivery->attempt++;

        try {
            $target = $guard->resolve($endpoint->url);
        } catch (UnsafeWebhookUrl $exception) {
            // Çözülemeyen ad geçici bir DNS sorunu olabilir: uç kapatılmaz, normal yeniden deneme ve devre kesici yolu işler.
            if ($exception->reason === 'unresolvable') {
                $this->fail($delivery, $endpoint, $notifier, null, null, 'blocked_destination:unresolvable', 0);

                return;
            }

            $endpoint->disable(WebhookEndpoint::DISABLED_SSRF);
            $this->finish($delivery, WebhookDelivery::STATUS_ABANDONED, error: 'blocked_destination:'.$exception->reason);
            $notifier->notify($endpoint);

            return;
        }

        // Çözülen IP'ye sabitleme (`CURLOPT_RESOLVE`) yalnız cURL işleyicisiyle çalışır; yoksa DNS yeniden çözülür (rebinding penceresi).
        if (! extension_loaded('curl')) {
            $this->finish($delivery, WebhookDelivery::STATUS_ABANDONED, error: 'curl_unavailable');

            return;
        }

        $timestamp = now()->getTimestamp();
        $started = microtime(true);

        try {
            $response = Http::withHeaders([
                WebhookSigner::HEADER => $signer->header($signer->secretsFor($endpoint), $timestamp, $delivery->payload),
                'X-Webhook-Id' => $delivery->public_id,
                'X-Webhook-Event' => $delivery->event,
                'User-Agent' => (string) config('app.name').'-Webhooks/1',
            ])
                ->withBody($delivery->payload, 'application/json')
                ->timeout(ApiOptions::webhookTimeoutSeconds())
                ->withoutRedirecting()
                ->withOptions(['curl' => [CURLOPT_RESOLVE => [$target->curlResolveEntry()]]])
                ->post($target->url);

            $duration = (int) round((microtime(true) - $started) * 1000);

            if ($response->successful()) {
                $this->succeed($delivery, $endpoint, $response->status(), (string) $response->body(), $duration);

                return;
            }

            $this->fail($delivery, $endpoint, $notifier, $response->status(), (string) $response->body(), 'http_'.$response->status(), $duration);
        } catch (Throwable $exception) {
            $this->fail($delivery, $endpoint, $notifier, null, null, $this->describe($exception), (int) round((microtime(true) - $started) * 1000));
        }
    }

    private function succeed(WebhookDelivery $delivery, WebhookEndpoint $endpoint, int $status, string $body, int $duration): void
    {
        $delivery->forceFill([
            'status' => WebhookDelivery::STATUS_SUCCEEDED,
            'response_status' => $status,
            'response_body' => $this->truncate($body, self::RESPONSE_BODY_LIMIT),
            'duration_ms' => $duration,
            'error' => null,
            'next_attempt_at' => null,
            'delivered_at' => now(),
        ])->save();

        $endpoint->recordSuccess();
    }

    private function fail(WebhookDelivery $delivery, WebhookEndpoint $endpoint, EndpointDisabledNotifier $notifier, ?int $status, ?string $body, string $error, int $duration): void
    {
        $backoff = ApiOptions::webhookBackoff();
        $retryIndex = $delivery->attempt - 1;
        $hasRetry = isset($backoff[$retryIndex]);

        $delivery->forceFill([
            'status' => $hasRetry ? WebhookDelivery::STATUS_RETRYING : WebhookDelivery::STATUS_FAILED,
            'response_status' => $status,
            'response_body' => $body === null ? null : $this->truncate($body, self::RESPONSE_BODY_LIMIT),
            'duration_ms' => $duration,
            'error' => $this->truncate($error, self::ERROR_LIMIT),
            'next_attempt_at' => $hasRetry ? now()->addSeconds($backoff[$retryIndex]) : null,
        ])->save();

        if ($endpoint->recordFailure()) {
            // Devre kesici açıldı: bekleyen yeniden deneme kuyruğa girmez, teslimat "vazgeçildi" olarak kapanır.
            $this->finish($delivery, WebhookDelivery::STATUS_ABANDONED, error: 'endpoint_disabled');
            $notifier->notify($endpoint);

            return;
        }

        if ($hasRetry) {
            self::dispatch($delivery->getKey())->onQueue(WebhookDispatcher::QUEUE)->delay(now()->addSeconds($backoff[$retryIndex]));
        }
    }

    private function finish(WebhookDelivery $delivery, string $status, string $error): void
    {
        $delivery->forceFill(['status' => $status, 'error' => $error, 'next_attempt_at' => null])->save();
    }

    /** İstisna metnini sır/adres sızdırmayacak biçimde kısaltır (URL'ler çıkarılır). */
    private function describe(Throwable $exception): string
    {
        $message = preg_replace('#https?://\S+#i', '[url]', $exception->getMessage()) ?? '';

        return class_basename($exception).': '.$message;
    }

    private function truncate(string $value, int $limit): string
    {
        return mb_strcut($value, 0, $limit);
    }
}

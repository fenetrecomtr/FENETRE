<?php

namespace App\Services\Webhooks;

use App\Models\Api\WebhookDelivery;
use App\Models\Api\WebhookEndpoint;
use App\Services\Api\ApiOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use stdClass;

/**
 * Bir olayı abone olan aktif uçlara teslimat kaydı + kuyruk işi olarak dağıtır. Yük (envelope) tek biçimdedir:
 * `{id, type, api_version, created_at, data}`; `id` aynı olayın tüm teslimatlarında (yeniden oynatma dahil) sabittir,
 * alıcı bununla tekilleştirir. İşler veritabanı işlemi tamamlandıktan sonra (`afterCommit`) kuyruğa girer.
 */
class WebhookDispatcher
{
    /** Teslimat işlerinin kuyruğu. */
    public const QUEUE = 'webhooks';

    /**
     * Olayı abone uçlara dağıtır.
     *
     * @param  array<string, mixed>  $data  Olay verisi; kişisel veri asgari tutulur, sır içermez.
     * @return int Oluşturulan teslimat sayısı.
     */
    public function dispatch(WebhookEventType $event, array $data): int
    {
        if (! ApiOptions::webhooksEnabled()) {
            return 0;
        }

        $eventId = (string) Str::ulid();

        return WebhookEndpoint::query()
            ->where('is_active', true)
            ->whereHas('events', fn ($query) => $query->where('event', $event->value))
            ->get()
            ->each(fn (WebhookEndpoint $endpoint) => $this->enqueue($endpoint, $event, $eventId, $data))
            ->count();
    }

    /** Ucun doğru çalıştığını göstermek için `webhook.test` olayını yalnız bu uca gönderir. */
    public function sendTest(WebhookEndpoint $endpoint): WebhookDelivery
    {
        return $this->enqueue($endpoint, WebhookEventType::Test, (string) Str::ulid(), ['message' => 'This is a test event.']);
    }

    /**
     * Önceki bir teslimatı aynı `event_id` ve yükle yeniden gönderir (yeni teslimat kaydı olarak).
     *
     * @throws InvalidArgumentException Yük saklama süresi nedeniyle silinmişse.
     */
    public function replay(WebhookDelivery $original): WebhookDelivery
    {
        if ($original->payload === null) {
            throw new InvalidArgumentException(__('api.webhooks.errors.payload_expired'));
        }

        return $this->createAndQueue($original->endpoint, $original->event, $original->event_id, $original->payload, $original->getKey());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function enqueue(WebhookEndpoint $endpoint, WebhookEventType $event, string $eventId, array $data): WebhookDelivery
    {
        $payload = json_encode([
            'id' => $eventId,
            'type' => $event->value,
            'api_version' => $endpoint->api_version,
            'created_at' => now()->toIso8601String(),
            'data' => $data === [] ? new stdClass : $data,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $this->createAndQueue($endpoint, $event->value, $eventId, $payload, null);
    }

    private function createAndQueue(WebhookEndpoint $endpoint, string $event, string $eventId, string $payload, ?int $replayOf): WebhookDelivery
    {
        $delivery = DB::transaction(fn (): WebhookDelivery => WebhookDelivery::query()->create([
            'webhook_endpoint_id' => $endpoint->getKey(),
            'event' => $event,
            'event_id' => $eventId,
            'payload' => $payload,
            'status' => WebhookDelivery::STATUS_PENDING,
            'replay_of_id' => $replayOf,
            'created_at' => now(),
        ]));

        DeliverWebhookJob::dispatch($delivery->getKey())->onQueue(self::QUEUE)->afterCommit();

        return $delivery;
    }
}

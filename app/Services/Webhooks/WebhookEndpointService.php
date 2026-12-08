<?php

namespace App\Services\Webhooks;

use App\Models\Api\WebhookEndpoint;
use App\Services\Api\ApiOptions;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Webhook uçlarının oluşturulması ve güncellenmesi. Adres her kayıtta SSRF korumasından geçer (kayıt anındaki
 * doğrulama kullanıcıya erken geri bildirim verir; asıl koruma her teslimat öncesi yeniden uygulanır).
 */
class WebhookEndpointService
{
    public function __construct(
        private readonly WebhookUrlGuard $guard,
        private readonly WebhookSecretRotator $rotator,
    ) {}

    /**
     * @param  array{name: string, url: string, description?: string|null}  $attributes
     * @param  list<string>  $events  Abone olunacak olay anahtarları.
     * @return array{0: WebhookEndpoint, 1: string} Uç ve gizli anahtarın düz değeri (yalnız şimdi görülebilir).
     *
     * @throws InvalidArgumentException Uç sınırı aşıldıysa.
     * @throws UnsafeWebhookUrl Adres güvenlik kuralına takıldıysa.
     */
    public function create(array $attributes, array $events): array
    {
        if (WebhookEndpoint::query()->count() >= ApiOptions::webhookMaxEndpoints()) {
            throw new InvalidArgumentException(__('api.webhooks.errors.limit', ['max' => ApiOptions::webhookMaxEndpoints()]));
        }

        $this->guard->resolve($attributes['url']);

        $secret = $this->rotator->generate();

        $endpoint = DB::transaction(function () use ($attributes, $events, $secret): WebhookEndpoint {
            $endpoint = new WebhookEndpoint($attributes);
            $endpoint->secret = $secret;
            $endpoint->is_active = true;
            $endpoint->save();
            $endpoint->syncEvents($events);

            return $endpoint;
        });

        return [$endpoint, $secret];
    }

    /**
     * @param  array{name: string, url: string, description?: string|null}  $attributes
     * @param  list<string>  $events
     *
     * @throws UnsafeWebhookUrl
     */
    public function update(WebhookEndpoint $endpoint, array $attributes, array $events): WebhookEndpoint
    {
        $this->guard->resolve($attributes['url']);

        DB::transaction(function () use ($endpoint, $attributes, $events): void {
            $endpoint->fill($attributes)->save();
            $endpoint->syncEvents($events);
        });

        return $endpoint;
    }
}

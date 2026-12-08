<?php

use App\Models\Api\WebhookDelivery;
use App\Models\Api\WebhookEndpoint;
use App\Services\Webhooks\WebhookUrlGuard;
use Illuminate\Support\Str;

/*
| Webhook testlerinin ortak yardımcıları. DNS'e çıkılmaz: ana makine adları sabit bir ortak IP'ye çözülür.
*/

/** `WebhookUrlGuard`'ı verilen çözümleyiciyle (varsayılan: genel bir IP) kaptan kaba bağlar. */
function webhookUseResolver(?Closure $resolver = null): void
{
    app()->instance(WebhookUrlGuard::class, new WebhookUrlGuard($resolver ?? fn (string $host): array => ['93.184.216.34']));
}

/** Etkin bir webhook ucu üretir. */
function webhookEndpoint(array $events = ['payment.succeeded'], array $attributes = []): WebhookEndpoint
{
    $endpoint = new WebhookEndpoint(['name' => 'Receiver', 'url' => 'https://hooks.example.test/in', 'description' => null]);
    $endpoint->secret = 'whsec_test_secret';
    $endpoint->is_active = true;
    $endpoint->forceFill($attributes)->save();
    $endpoint->syncEvents($events);

    return $endpoint;
}

/** Bekleyen bir teslimat kaydı üretir. */
function webhookDelivery(WebhookEndpoint $endpoint, array $attributes = []): WebhookDelivery
{
    return WebhookDelivery::query()->create([
        'webhook_endpoint_id' => $endpoint->getKey(),
        'event' => 'payment.succeeded',
        'event_id' => (string) Str::ulid(),
        'payload' => '{"id":"x","type":"payment.succeeded","data":{}}',
        'status' => WebhookDelivery::STATUS_PENDING,
        'created_at' => now(),
        ...$attributes,
    ]);
}

<?php

use App\Models\Api\WebhookDelivery;
use App\Models\Api\WebhookEndpoint;
use App\Services\Webhooks\DeliverWebhookJob;
use App\Services\Webhooks\WebhookStaleRecovery;
use Illuminate\Support\Facades\Queue;

require_once __DIR__.'/WebhookTestHelpers.php';

it('counts concurrent failures atomically even with stale in-memory models', function (): void {
    $endpoint = webhookEndpoint();

    // İki işçi aynı ucu aynı anda (eski sayaçla) belleğe almıştır.
    $workerA = WebhookEndpoint::query()->findOrFail($endpoint->getKey());
    $workerB = WebhookEndpoint::query()->findOrFail($endpoint->getKey());

    $workerA->recordFailure();
    $workerB->recordFailure();

    expect($endpoint->fresh()->consecutive_failures)->toBe(2)
        ->and($workerB->consecutive_failures)->toBe(2);
});

it('reports the circuit breaker opening to exactly one worker', function (): void {
    config(['api.webhooks.disable_after_failures' => 2]);
    $endpoint = webhookEndpoint();
    $workerA = WebhookEndpoint::query()->findOrFail($endpoint->getKey());
    $workerB = WebhookEndpoint::query()->findOrFail($endpoint->getKey());

    $first = $workerA->recordFailure();
    $second = $workerB->recordFailure();
    $third = $workerA->recordFailure();

    expect([$first, $second, $third])->toBe([false, true, false])
        ->and($endpoint->fresh()->is_active)->toBeFalse()
        ->and($endpoint->fresh()->disabled_reason)->toBe(WebhookEndpoint::DISABLED_FAILURES);
});

it('resets the failure counter on success', function (): void {
    $endpoint = webhookEndpoint();
    $endpoint->recordFailure();
    $endpoint->recordSuccess();

    expect($endpoint->fresh()->consecutive_failures)->toBe(0);
});

it('requeues retrying deliveries whose scheduled job was lost', function (): void {
    Queue::fake();
    $endpoint = webhookEndpoint();
    $lost = webhookDelivery($endpoint, ['status' => WebhookDelivery::STATUS_RETRYING, 'next_attempt_at' => now()->subMinutes(WebhookStaleRecovery::OVERDUE_MINUTES + 5)]);
    $waiting = webhookDelivery($endpoint, ['status' => WebhookDelivery::STATUS_RETRYING, 'next_attempt_at' => now()->addMinutes(5)]);
    $stalePending = webhookDelivery($endpoint, ['created_at' => now()->subMinutes(WebhookStaleRecovery::PENDING_MINUTES + 5)]);
    $freshPending = webhookDelivery($endpoint);
    $done = webhookDelivery($endpoint, ['status' => WebhookDelivery::STATUS_SUCCEEDED]);

    expect(app(WebhookStaleRecovery::class)->recover())->toBe(2);

    Queue::assertPushed(DeliverWebhookJob::class, 2);
    Queue::assertPushed(DeliverWebhookJob::class, fn (DeliverWebhookJob $job): bool => in_array($job->deliveryId, [$lost->id, $stalePending->id], true));

    // Aynı kayıt bir sonraki taramada yeniden seçilmez.
    expect(app(WebhookStaleRecovery::class)->recover())->toBe(0)
        ->and($waiting->fresh()->status)->toBe(WebhookDelivery::STATUS_RETRYING)
        ->and($freshPending->fresh()->status)->toBe(WebhookDelivery::STATUS_PENDING)
        ->and($done->fresh()->status)->toBe(WebhookDelivery::STATUS_SUCCEEDED);
});

it('exposes the recovery command', function (): void {
    Queue::fake();

    $this->artisan('webhooks:recover-stale')->assertSuccessful();
});

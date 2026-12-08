<?php

use App\Enums\Comms\NotificationEvent;
use App\Models\Api\WebhookDelivery;
use App\Models\License;
use App\Services\Comms\NotificationDispatcher;
use App\Services\Integration\Signals\LicenseSignals;
use App\Services\Webhooks\WebhookEventType;
use App\Services\Webhooks\WebhookRelay;
use Illuminate\Support\Facades\Queue;

require_once __DIR__.'/WebhookTestHelpers.php';

/*
| Giden webhook tetikleyicisi: alan olayları (lisans, ödeme, abonelik, fatura, destek) bildirim hattından geçerken
| abone uçlara teslimat kaydı olarak düşer; yük kişisel veri ve iç kimlik taşımaz.
*/

beforeEach(function () {
    Queue::fake();
    config(['api.webhooks.enabled' => true]);
});

it('relays every subscribable webhook event that has a catalog counterpart', function (WebhookEventType $type) {
    $endpoint = webhookEndpoint([$type->value]);

    app(NotificationDispatcher::class)->dispatch($type->value, ['recipients' => [], 'dedupe' => 'relay-'.$type->value]);

    $delivery = WebhookDelivery::query()->where('webhook_endpoint_id', $endpoint->getKey())->sole();

    expect($delivery->event)->toBe($type->value)
        ->and($delivery->status)->toBe(WebhookDelivery::STATUS_PENDING);
})->with(fn (): array => collect(WebhookEventType::subscribable())->mapWithKeys(fn (WebhookEventType $type): array => [$type->value => $type])->all());

it('keeps every subscribable webhook event name identical to its catalog event', function () {
    foreach (WebhookEventType::subscribable() as $type) {
        expect(NotificationEvent::tryFrom($type->value))->not->toBeNull($type->value);
    }
});

it('sends license signals to subscribed endpoints without personal data or internal ids', function () {
    $endpoint = webhookEndpoint(['license.issued']);
    $license = License::factory()->create();

    app(LicenseSignals::class)->issued($license);

    $delivery = WebhookDelivery::query()->where('webhook_endpoint_id', $endpoint->getKey())->sole();
    $payload = json_decode((string) $delivery->payload, true);

    expect($payload['type'])->toBe('license.issued')
        ->and($payload['data']['subject']['type'])->toBe('License')
        ->and($payload['data']['subject']['id'])->toBe($license->public_id)
        ->and((string) $delivery->payload)->not->toContain((string) $license->customer?->name)
        ->and($payload['data'])->not->toHaveKey('customer');
});

it('does not deliver the same deduplicated event twice', function () {
    $endpoint = webhookEndpoint(['payment.succeeded']);
    $relay = app(WebhookRelay::class);

    $relay->relay(NotificationEvent::PaymentSucceeded, ['dedupe' => 'pay-1']);
    $relay->relay(NotificationEvent::PaymentSucceeded, ['dedupe' => 'pay-1']);
    $relay->relay(NotificationEvent::PaymentSucceeded, ['dedupe' => 'pay-2']);

    expect(WebhookDelivery::query()->where('webhook_endpoint_id', $endpoint->getKey())->count())->toBe(2);
});

it('strips personal and secret variables from the payload', function () {
    $endpoint = webhookEndpoint(['billing.invoice_issued']);

    app(WebhookRelay::class)->relay(NotificationEvent::BillingInvoiceIssued, ['data' => [
        'invoice.number' => 'INV-1',
        'invoice.total' => '100.0000',
        'customer.name' => 'Ada Lovelace',
        'contact.email' => 'ada@example.test',
        'action_url' => 'https://example.test/pay?token=abc',
        'license.hint' => 'ABCD-****',
        'recipient.phone' => '+905000000000',
    ]]);

    $payload = (string) WebhookDelivery::query()->where('webhook_endpoint_id', $endpoint->getKey())->sole()->payload;

    expect($payload)->toContain('INV-1')
        ->and($payload)->not->toContain('Ada')->not->toContain('ada@example.test')->not->toContain('token=abc')
        ->not->toContain('ABCD')->not->toContain('+9050');
});

it('ignores catalog events without a webhook counterpart and never fails the caller', function () {
    $endpoint = webhookEndpoint(['payment.succeeded']);

    expect(app(WebhookRelay::class)->relay(NotificationEvent::SupportTicketAssigned, []))->toBe(0)
        ->and(WebhookDelivery::query()->where('webhook_endpoint_id', $endpoint->getKey())->count())->toBe(0);
});

it('relays nothing while webhooks are switched off', function () {
    config(['api.webhooks.enabled' => false]);
    webhookEndpoint(['payment.succeeded']);

    expect(app(WebhookRelay::class)->relay(NotificationEvent::PaymentSucceeded, []))->toBe(0);
});

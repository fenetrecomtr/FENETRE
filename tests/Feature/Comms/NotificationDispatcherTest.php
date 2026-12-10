<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationEvent;
use App\Enums\Comms\SuppressionReason;
use App\Models\Comms\OutboundMessage;
use App\Models\User;
use App\Services\Comms\Jobs\SendMailMessageJob;
use App\Services\Comms\NotificationDispatcher;
use App\Services\Comms\SuppressionService;
use App\Services\Comms\UnknownNotificationEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

require_once __DIR__.'/CommsHelpers.php';

beforeEach(function () {
    $this->dispatcher = app(NotificationDispatcher::class);
});

it('rejects an event key that is not in the catalog', function () {
    $this->dispatcher->dispatch('nope.nothing', []);
})->throws(UnknownNotificationEvent::class);

it('queues the mail on the severity queue and records a queued outbound message', function () {
    Queue::fake();
    $customer = commsCustomer();

    $result = $this->dispatcher->dispatch(NotificationEvent::PaymentFailed, [
        'customer' => $customer,
        'data' => ['customer.name' => $customer->name, 'payment.amount' => '10,00 EUR', 'reason' => 'declined'],
    ]);

    Queue::assertPushed(SendMailMessageJob::class, fn (SendMailMessageJob $job): bool => $job->queue === 'messages');

    $message = OutboundMessage::query()->sole();

    expect($result->messages)->toHaveCount(1)
        ->and($message->status)->toBe(MessageStatus::Queued)
        ->and($message->channel)->toBe(MessageChannel::Mail)
        ->and($message->event)->toBe('payment.failed')
        ->and($message->body_text)->toContain('declined');
});

it('sends through the log driver when the queue runs and keeps secrets out of the record', function () {
    config(['comms.mail.transports' => ['log'], 'comms.mail.suppress_in_non_production' => false]);
    $customer = commsCustomer();

    $this->dispatcher->dispatch(NotificationEvent::PaymentFailed, [
        'customer' => $customer,
        'data' => ['customer.name' => $customer->name, 'payment.amount' => '10,00 EUR', 'reason' => 'declined'],
    ]);

    $message = OutboundMessage::query()->sole();

    expect($message->status)->toBe(MessageStatus::Sent)
        ->and($message->driver)->toBe('log')
        ->and($message->attempts)->toBe(1);

    $raw = DB::table('comms_outbound_messages')->find($message->id);

    // Ham alıcı adresi düz metin saklanmaz; maskeli gösterim vardır.
    expect(json_encode($raw))->not->toContain('musteri@example.com')
        ->and($message->maskedRecipient())->toContain('***');
});

it('delivers to staff in the panel only and never creates an outbound row', function () {
    User::factory()->owner()->create();

    $this->dispatcher->dispatch(NotificationEvent::LicenseExpiring, ['data' => [
        'customer.name' => 'X', 'plan.name' => 'Pro', 'license.hint' => 'abcd', 'license.expires_at' => now(), 'license.days_left' => 5,
    ]]);

    expect(DB::table('notifications')->count())->toBe(1)
        ->and(OutboundMessage::query()->count())->toBe(0);
});

it('throttles identical repeats of a storm-prone event within the window', function () {
    User::factory()->owner()->create();
    $context = ['data' => ['provider' => 'x']];

    $first = $this->dispatcher->dispatch(NotificationEvent::PaymentWebhookInvalid, $context);
    $second = $this->dispatcher->dispatch(NotificationEvent::PaymentWebhookInvalid, $context);

    expect($first->throttled)->toBe(0)
        ->and($first->recipients)->toBe(1)
        ->and($second->throttled)->toBe(1)
        ->and(DB::table('notifications')->count())->toBe(1);
});

it('creates no duplicate message for the same dedupe key', function () {
    Queue::fake();
    $customer = commsCustomer();
    $context = ['customer' => $customer, 'dedupe' => 'invoice-1', 'data' => ['customer.name' => 'X', 'payment.amount' => '1', 'reason' => 'r']];

    $this->dispatcher->dispatch(NotificationEvent::PaymentFailed, $context);
    $this->dispatcher->dispatch(NotificationEvent::PaymentFailed, $context);

    expect(OutboundMessage::query()->count())->toBe(1);
});

it('swallows pipeline errors so the business flow is not broken', function () {
    Log::spy();

    $result = $this->dispatcher->dispatch(NotificationEvent::PaymentFailed, ['recipients' => [new stdClass]]);

    expect($result->failed)->toBeTrue()
        ->and(OutboundMessage::query()->count())->toBe(0)
        ->and(DB::table('notifications')->count())->toBe(0);

    Log::shouldHaveReceived('error')->withArgs(fn (string $message): bool => $message === 'comms.dispatch_failed')->once();
});

it('records a suppressed message for a suppressed address without sending', function () {
    Queue::fake();
    $customer = commsCustomer();
    app(SuppressionService::class)->suppress(MessageChannel::Mail, 'musteri@example.com', SuppressionReason::BounceHard);

    $this->dispatcher->dispatch(NotificationEvent::PaymentFailed, ['customer' => $customer, 'data' => ['customer.name' => 'X', 'payment.amount' => '1', 'reason' => 'r']]);

    Queue::assertNothingPushed();
    expect(OutboundMessage::query()->sole()->status)->toBe(MessageStatus::Suppressed);
});

it('also sends billing messages to contacts flagged to receive them, never twice to the same address', function () {
    $captured = commsCaptureMail();
    $customer = commsCustomer();
    $finance = $customer->contacts()->create(['name' => 'Finans', 'email' => 'finans@example.com']);
    $other = $customer->contacts()->create(['name' => 'Diğer', 'email' => 'diger@example.com']);
    $same = $customer->contacts()->create(['name' => 'Aynı', 'email' => $customer->email]);
    DB::table('customer_contacts')->whereIn('id', [$finance->getKey(), $same->getKey()])->update(['receives_billing' => true]);

    app(NotificationDispatcher::class)->dispatch(NotificationEvent::PaymentFailed, ['customer' => $customer, 'data' => ['customer.name' => 'X', 'payment.amount' => '1', 'reason' => 'declined']]);

    $to = collect($captured)->map(fn ($mail) => $mail->to)->sort()->values()->all();

    expect($to)->toContain('finans@example.com')->not->toContain('diger@example.com')
        ->and(collect($to)->filter(fn ($address) => $address === $customer->email)->count())->toBe(1);
});

<?php

use App\Enums\Support\SupportNotificationEvent;
use App\Enums\Support\TicketChannel;
use App\Filament\Resources\Support\Tickets\Pages\ViewTicket;
use App\Livewire\Support\TicketForm;
use App\Models\Customer;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Support\SupportSlaPolicy;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Support\AutoResponderGuard;
use App\Services\Support\Data\MessageData;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\Inbound\InboundEmailProcessor;
use App\Services\Support\TicketService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Support\Inbound\InboundTestHelpers as Mail;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    Storage::fake('support');
    Storage::fake('support_raw');
    $this->queue = SupportTestHelpers::defaultQueue();
    $this->notifications = SupportTestHelpers::recordNotifications();
    $this->customer = Customer::create(['type' => 'organization', 'name' => 'Acme', 'email' => 'owner@acme.example.test', 'locale' => 'en']);
    $this->customer->contacts()->create(['name' => 'Buyer', 'email' => 'buyer@acme.example.test']);
});

function openAsSender(string $email, TicketChannel $channel, bool $verified = false): Ticket
{
    return app(TicketService::class)->open(new OpenTicketData(
        subject: 'Question', body: 'Hello there, I need help.', requesterName: 'Buyer', requesterEmail: $email, channel: $channel, senderVerified: $verified,
    ));
}

it('does not link an unverified web-form sender to a customer by e-mail', function () {
    $ticket = openAsSender('buyer@acme.example.test', TicketChannel::WebForm);

    expect($ticket->customer_id)->toBeNull()->and($ticket->sender_verified)->toBeFalse();
});

it('links verified senders and agent-recorded tickets automatically', function () {
    expect(openAsSender('buyer@acme.example.test', TicketChannel::Email, verified: true)->customer_id)->toBe($this->customer->getKey())
        ->and(openAsSender('buyer@acme.example.test', TicketChannel::Phone)->customer_id)->toBe($this->customer->getKey());
});

it('keeps a spoofed customer address out of customer-based rules and VIP linking', function () {
    $processor = app(InboundEmailProcessor::class);
    $mailbox = Mail::mailbox($this->queue);
    $raw = str_replace('deniz@customer.example.test', 'buyer@acme.example.test', Mail::fixture('plain_new_ticket.eml'));

    // Başlık yok: gönderen doğrulanamadı -> müşteri bağı kurulmaz.
    $unverified = $processor->process($mailbox, $raw)->ticket;
    expect($unverified->customer_id)->toBeNull()->and($unverified->sender_verified)->toBeFalse();

    // Hizalı DMARC geçişi: aynı adres bu kez bağlanır.
    $verified = $processor->process($mailbox, Mail::authenticated(str_replace('plain-1@', 'plain-9@', $raw), 'dmarc=pass header.from=acme.example.test'))->ticket;
    expect($verified->customer_id)->toBe($this->customer->getKey())->and($verified->sender_verified)->toBeTrue();
});

it('shows an unverified badge and a match suggestion in the agent view', function () {
    $ticket = openAsSender('buyer@acme.example.test', TicketChannel::WebForm);

    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()])
        ->assertSee(__('support_panel.context.sender_unverified'))
        ->assertSee('Acme');
});

it('does not send the acknowledgement to an unverified e-mail sender (backscatter)', function () {
    openAsSender('victim@third-party.example.test', TicketChannel::Email);
    expect($this->notifications->has(SupportNotificationEvent::TicketOpenedAcknowledgement))->toBeFalse();

    openAsSender('real@customer.example.test', TicketChannel::Email, verified: true);
    expect($this->notifications->count(SupportNotificationEvent::TicketOpenedAcknowledgement))->toBe(1);
});

it('sends at most one automatic reply per hour to the same address', function () {
    Carbon::setTestNow('2026-12-07 10:00:00');
    openAsSender('ada@example.com', TicketChannel::WebForm);
    openAsSender('ada@example.com', TicketChannel::WebForm);
    openAsSender('ADA@example.com', TicketChannel::WebForm);

    expect($this->notifications->count(SupportNotificationEvent::TicketOpenedAcknowledgement))->toBe(1);

    Cache::flush();
    openAsSender('ada@example.com', TicketChannel::WebForm);
    expect($this->notifications->count(SupportNotificationEvent::TicketOpenedAcknowledgement))->toBe(2);
    Carbon::setTestNow();
});

it('lets the guard limit be configured', function () {
    config(['support.autoresponder.per_address_per_hour' => 2]);
    $guard = app(AutoResponderGuard::class);

    expect([$guard->allow('x@example.com'), $guard->allow('x@example.com'), $guard->allow('x@example.com'), $guard->allow('y@example.com')])->toBe([true, true, false, true]);
});

it('carries license, plan and domain context into a follow-up ticket', function () {
    $license = License::factory()->create();
    $activation = LicenseActivation::factory()->create(['license_id' => $license->getKey(), 'domain' => 'erp.customer.example.test']);
    $service = app(TicketService::class);
    $policy = SupportSlaPolicy::factory()->withTargets()->create(['plan_id' => $license->plan_id]);

    $first = $service->open(new OpenTicketData(
        subject: 'ERP down', body: 'It is down for us.', requesterName: 'Ops', requesterEmail: 'ops@customer.example.test', channel: TicketChannel::Erp,
        customerId: $license->customer_id, installationId: $activation->installation_id, planId: $license->plan_id,
        licenseStatus: $license->status->value, reportedDomain: $activation->domain, reportedVersion: '1.4.2', licenseId: $license->getKey(),
    ));
    $service->resolve($first->refresh());
    $service->close($first->refresh());

    $followUp = $service->receiveCustomerMessage($first->refresh(), new MessageData('Still broken after the fix.', channel: TicketChannel::Erp))->ticket;

    expect($first->sla_policy_id)->toBe($policy->getKey())
        ->and($followUp->getKey())->not->toBe($first->getKey())
        ->and($followUp->license_id)->toBe($license->getKey())
        ->and($followUp->reported_domain)->toBe('erp.customer.example.test')
        ->and($followUp->reported_version)->toBe('1.4.2')
        ->and($followUp->sla_policy_id)->toBe($policy->getKey())
        ->and($followUp->slaPolicy->plan_id)->toBe($license->plan_id)
        ->and($followUp->customer_id)->toBe($license->customer_id)
        ->and($followUp->sender_verified)->toBeTrue();
});

it('binds a ticket to the license when the contact form key and domain verify, and ignores wrong keys silently', function () {
    $license = License::factory()->create();
    $activation = LicenseActivation::factory()->create(['license_id' => $license->getKey(), 'domain' => 'erp.customer.example.test']);
    Carbon::setTestNow('2026-12-07 07:00:00');

    $submit = function (array $values) {
        $component = Livewire::test(TicketForm::class)->set([
            'name' => 'Ada', 'email' => 'ada@example.com', 'subject' => 'Lisans sorunu', 'body' => 'Etkinleştirme hata veriyor, destek rica ederim.', 'consent' => true,
            ...$values,
        ]);
        Carbon::setTestNow(now()->addSeconds(10));

        return $component->call('submit')->assertHasNoErrors();
    };

    $submit(['licenseKey' => 'WRONG-KEY-0000', 'domain' => $activation->domain, 'subject' => 'Yanlış anahtar']);
    $wrong = Ticket::query()->where('subject', 'Yanlış anahtar')->sole();
    expect($wrong->license_id)->toBeNull()->and($wrong->customer_id)->toBeNull();

    $submit(['licenseKey' => $license->key, 'domain' => $activation->domain, 'subject' => 'Doğru anahtar', 'email' => 'grace@example.com']);
    $bound = Ticket::query()->where('subject', 'Doğru anahtar')->sole();
    expect($bound->license_id)->toBe($license->getKey())
        ->and($bound->customer_id)->toBe($license->customer_id)
        ->and($bound->sender_verified)->toBeTrue()
        ->and($bound->reported_domain)->toBe($activation->domain);
    Carbon::setTestNow();
});

it('does not reveal anything about a wrong license key to the visitor', function () {
    Carbon::setTestNow('2026-12-07 07:00:00');
    $component = Livewire::test(TicketForm::class)->set(['name' => 'Ada', 'email' => 'ada@example.com', 'subject' => 'Konu başlığı', 'body' => 'Yeterince uzun bir ileti metni.', 'consent' => true, 'licenseKey' => 'nope', 'domain' => 'x.example.test']);
    Carbon::setTestNow(now()->addSeconds(10));

    $component->call('submit')->assertHasNoErrors('licenseKey')->assertHasNoErrors('form');
    Carbon::setTestNow();
});

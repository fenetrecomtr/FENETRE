<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\SuppressionReason;
use App\Enums\Monitoring\IncidentStatus;
use App\Models\Monitoring\ComponentSubscriber;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use App\Services\Comms\SuppressionService;
use App\Services\Monitoring\Status\Subscriptions\StatusMail;
use App\Services\Monitoring\Status\Subscriptions\SubscriberStatus;
use App\Services\Monitoring\Status\Subscriptions\SubscriptionService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Monitoring\Status\StatusFixtures;

require_once __DIR__.'/StatusFixtures.php';

beforeEach(function (): void {
    StatusFixtures::enable();
    Cache::flush();
    Mail::fake();
});

/** Onaylı bir abone oluşturur. */
function confirmedSubscriber(string $email = 'reader@example.com', string $locale = 'en'): ComponentSubscriber
{
    app(SubscriptionService::class)->request($email, $locale);
    $subscriber = ComponentSubscriber::query()->latest('id')->firstOrFail();
    app(SubscriptionService::class)->confirm($subscriber);

    return $subscriber->fresh();
}

it('registers a pending subscriber and queues a confirmation mail only', function (): void {
    $this->post('/status/subscriptions', ['email' => 'Reader@Example.com', 'lang' => 'en'])
        ->assertRedirect(route('status.subscription.received', ['lang' => 'en']))
        ->assertStatus(303);

    $subscriber = ComponentSubscriber::query()->sole();

    expect($subscriber->status)->toBe(SubscriberStatus::Pending)
        ->and($subscriber->email)->toBe('reader@example.com')
        ->and($subscriber->confirmed_at)->toBeNull();

    Mail::assertQueued(StatusMail::class, fn (StatusMail $mail): bool => $mail->kind === StatusMail::CONFIRM && $mail->hasTo('reader@example.com'));
    Mail::assertQueuedCount(1);
});

it('stores the address encrypted and never in clear text', function (): void {
    $this->post('/status/subscriptions', ['email' => 'secret.reader@example.com']);

    $raw = DB::table('monitoring_component_subscribers')->first();

    expect($raw->email)->not->toContain('secret.reader')
        ->and($raw->email_hash)->toHaveLength(64);
});

it('gives the same answer for new, pending and confirmed addresses so addresses cannot be probed', function (): void {
    $confirmed = confirmedSubscriber('known@example.com');
    Mail::fake();

    $new = $this->post('/status/subscriptions', ['email' => 'fresh@example.com']);
    $known = $this->post('/status/subscriptions', ['email' => 'known@example.com']);

    expect($new->getStatusCode())->toBe($known->getStatusCode())
        ->and($new->headers->get('Location'))->toBe($known->headers->get('Location'));

    Mail::assertQueuedCount(1);
    expect($confirmed->fresh()->status)->toBe(SubscriberStatus::Confirmed);
});

it('does not resend the confirmation within the cool-down but does afterwards', function (): void {
    $this->post('/status/subscriptions', ['email' => 'again@example.com']);
    $this->post('/status/subscriptions', ['email' => 'again@example.com']);
    Mail::assertQueuedCount(1);

    ComponentSubscriber::query()->update(['confirmation_sent_at' => now()->subMinutes(10)]);
    $this->post('/status/subscriptions', ['email' => 'again@example.com']);

    Mail::assertQueuedCount(2);
    expect(ComponentSubscriber::query()->count())->toBe(1);
});

it('rejects invalid addresses and silently drops honeypot submissions', function (): void {
    $this->post('/status/subscriptions', ['email' => 'not-an-address'])->assertStatus(422);
    $this->post('/status/subscriptions', ['email' => ''])->assertStatus(422);
    $this->post('/status/subscriptions', ['email' => 'bot@example.com', 'website' => 'http://spam.example'])->assertRedirect();

    expect(ComponentSubscriber::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

it('does not subscribe a suppressed address', function (): void {
    app(SuppressionService::class)->suppress(MessageChannel::Mail, 'blocked@example.com', SuppressionReason::Manual);

    $this->post('/status/subscriptions', ['email' => 'blocked@example.com'])->assertRedirect();

    expect(ComponentSubscriber::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

it('rate-limits repeated attempts for one address and per IP', function (): void {
    foreach (range(1, 3) as $_) {
        $this->post('/status/subscriptions', ['email' => 'flood@example.com'])->assertRedirect();
    }

    $this->post('/status/subscriptions', ['email' => 'flood@example.com'])->assertStatus(429);

    Cache::flush();
    foreach (range(1, 5) as $i) {
        $this->post('/status/subscriptions', ['email' => "ip{$i}@example.com"])->assertRedirect();
    }
    $this->post('/status/subscriptions', ['email' => 'ip6@example.com'])->assertStatus(429);
});

it('confirms only through a POST on a valid signed link, never on a GET', function (): void {
    app(SubscriptionService::class)->request('reader@example.com', 'en');
    $subscriber = ComponentSubscriber::query()->sole();
    $url = app(SubscriptionService::class)->confirmUrl($subscriber);

    $this->get($url)->assertOk();
    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Pending);

    $this->post($url)->assertOk();
    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Confirmed)
        ->and($subscriber->fresh()->confirmed_at)->not->toBeNull();
});

it('rejects tampered, foreign and expired links', function (): void {
    app(SubscriptionService::class)->request('reader@example.com', 'en');
    $subscriber = ComponentSubscriber::query()->sole();
    $other = confirmedSubscriber('other@example.com');
    $service = app(SubscriptionService::class);

    $url = $service->confirmUrl($subscriber);

    $this->post($url.'x')->assertForbidden();
    $this->post(str_replace($subscriber->public_id, $other->public_id, $url))->assertForbidden();
    $this->post(route('status.subscription.confirm', ['subscriber' => $subscriber->public_id]))->assertForbidden();

    $this->travel(73)->hours();
    $this->post($url)->assertForbidden();

    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Pending);
});

it('unsubscribes through a signed link and by one-click POST without a session', function (): void {
    $subscriber = confirmedSubscriber();
    $url = app(SubscriptionService::class)->unsubscribeUrl($subscriber);

    $this->get($url)->assertOk();
    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Confirmed);

    $this->post($url)->assertOk();
    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Unsubscribed)
        ->and($subscriber->fresh()->unsubscribed_at)->not->toBeNull();
});

it('requires a fresh confirmation to resubscribe after unsubscribing', function (): void {
    $subscriber = confirmedSubscriber();
    app(SubscriptionService::class)->unsubscribe($subscriber);
    Mail::fake();

    app(SubscriptionService::class)->request('reader@example.com', 'en');

    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Pending);
    Mail::assertQueued(StatusMail::class, fn (StatusMail $mail): bool => $mail->kind === StatusMail::CONFIRM);
});

it('notifies confirmed subscribers only when an incident is published', function (): void {
    $reader = confirmedSubscriber('reader@example.com');
    app(SubscriptionService::class)->request('pending@example.com', 'en');
    $left = confirmedSubscriber('left@example.com');
    app(SubscriptionService::class)->unsubscribe($left);
    Mail::fake();

    $incident = MonitoringIncident::factory()->create(['monitor_id' => InstallationMonitor::factory()->down(), 'is_public' => false]);
    Mail::assertNothingQueued();

    $incident->update(['is_public' => true]);

    Mail::assertQueuedCount(1);
    Mail::assertQueued(StatusMail::class, fn (StatusMail $mail): bool => $mail->kind === StatusMail::INCIDENT_PUBLISHED && $mail->hasTo($reader->email));
});

it('sends resolution, update and maintenance notices once each', function (): void {
    confirmedSubscriber();
    Mail::fake();

    $incident = StatusFixtures::publicIncident(InstallationMonitor::factory()->down()->create(), body: null);
    Mail::assertQueued(StatusMail::class, fn (StatusMail $mail): bool => $mail->kind === StatusMail::INCIDENT_PUBLISHED);

    StatusFixtures::publicIncident(InstallationMonitor::factory()->down()->create(), body: 'We found the cause.');
    Mail::assertQueued(StatusMail::class, fn (StatusMail $mail): bool => $mail->kind === StatusMail::INCIDENT_UPDATE);

    $incident->update(['status' => IncidentStatus::Resolved, 'resolved_at' => now()]);
    Mail::assertQueued(StatusMail::class, fn (StatusMail $mail): bool => $mail->kind === StatusMail::INCIDENT_RESOLVED);

    StatusFixtures::publicMaintenance();
    Mail::assertQueued(StatusMail::class, fn (StatusMail $mail): bool => $mail->kind === StatusMail::MAINTENANCE);

    $incident->update(['postmortem' => 'Notes']);
    Mail::assertQueuedCount(5);
});

it('renders notices in the subscriber language with an unsubscribe link and no customer data', function (): void {
    $subscriber = confirmedSubscriber('leser@example.com', 'de');
    $monitor = InstallationMonitor::factory()->down()->create();
    $incident = StatusFixtures::publicIncident($monitor, 'Wir untersuchen das Problem.', 'de');

    $mail = new StatusMail($subscriber, StatusMail::INCIDENT_PUBLISHED, $incident->public_id);
    $mail->locale('de');
    $html = $mail->render();

    expect($html)->toContain('Dienstausfall')
        ->and($html)->toContain('Wir untersuchen das Problem.')
        ->and($html)->toContain('/unsubscribe')
        ->and($html)->not->toContain((string) $monitor->installation->domain)
        ->and($html)->not->toContain((string) $monitor->installation->label)
        ->and($mail->headers()->text['List-Unsubscribe-Post'])->toBe('List-Unsubscribe=One-Click');
});

it('renders the confirmation mail with the signed confirm link', function (): void {
    app(SubscriptionService::class)->request('reader@example.com', 'fr');
    $subscriber = ComponentSubscriber::query()->sole();

    $mail = new StatusMail($subscriber, StatusMail::CONFIRM);
    $mail->locale('fr');

    expect(html_entity_decode($mail->render(), ENT_QUOTES))->toContain('signature=')->toContain('/confirm')->toContain('Confirmer l’abonnement');
});

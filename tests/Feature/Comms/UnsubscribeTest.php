<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationCategory;
use App\Enums\Comms\NotificationEvent;
use App\Models\Comms\ContactPreference;
use App\Models\Comms\OutboundMessage;
use App\Models\User;
use App\Services\Comms\NotificationDispatcher;
use App\Services\Comms\Panel\MessageResender;
use App\Services\Comms\Preferences\ContactPreferenceService;
use App\Services\Comms\Preferences\UnsubscribeLinkSigner;
use App\Services\Comms\Recipient;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/CommsHelpers.php';

/*
| Abonelik tercihi ve tek tıkla çıkış: imzalı bağlantı, RFC 8058 başlıkları, kilitli kategorilerin kapatılamaması,
| çıkıştan sonra gönderimin durması.
*/

beforeEach(function () {
    $this->signer = app(UnsubscribeLinkSigner::class);
    $this->customer = commsCustomer();
});

it('adds List-Unsubscribe headers and a footer link only to unsubscribable categories', function () {
    $captured = commsCaptureMail();

    app(NotificationDispatcher::class)->dispatch(NotificationEvent::ReleasePublished, ['customer' => $this->customer, 'data' => ['release.version' => '2.0', 'release.channel' => 'stable', 'release.notes' => 'Notes']]);
    app(NotificationDispatcher::class)->dispatch(NotificationEvent::PaymentFailed, ['customer' => $this->customer, 'data' => ['customer.name' => 'X', 'payment.amount' => '1', 'reason' => 'declined']]);

    [$product, $billing] = [$captured[0], $captured[1]];

    expect($product->headers['List-Unsubscribe'])->toStartWith('<http')->toContain('/preferences/')->toContain('signature=')
        ->and($product->headers['List-Unsubscribe-Post'])->toBe('List-Unsubscribe=One-Click')
        ->and($product->html)->toContain('/preferences/')
        ->and($billing->headers)->not->toHaveKey('List-Unsubscribe')
        ->and($billing->html)->not->toContain('/preferences/');
});

it('shows the preference page for a valid signed link without leaking internal ids', function () {
    $url = $this->signer->pageUrl(ContactPreference::TYPE_CUSTOMER, $this->customer->getKey(), 'en');

    $response = $this->get($url);

    $response->assertOk()
        ->assertSee('name="subscribe[product]"', false)
        ->assertSee('noindex', false)
        ->assertHeader('Referrer-Policy', 'no-referrer');

    expect($url)->not->toContain('/preferences/'.$this->customer->getKey());
});

it('rejects a tampered or unsigned link', function () {
    $url = $this->signer->pageUrl(ContactPreference::TYPE_CUSTOMER, $this->customer->getKey(), 'en');

    $this->get($url.'x')->assertForbidden();
    $this->get(explode('?signature=', $url)[0])->assertForbidden();
    $this->get(URL::signedRoute(UnsubscribeLinkSigner::ROUTE_PAGE, ['token' => 'not-a-token']))->assertNotFound();
});

it('unsubscribes with a single POST (RFC 8058) and stops further product mail', function () {
    $captured = commsCaptureMail();
    $url = $this->signer->oneClickUrl(ContactPreference::TYPE_CUSTOMER, $this->customer->getKey(), NotificationCategory::Product, 'en');

    $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk();

    expect(app(ContactPreferenceService::class)->isSubscribed(ContactPreference::TYPE_CUSTOMER, $this->customer->getKey(), NotificationCategory::Product))->toBeFalse();

    app(NotificationDispatcher::class)->dispatch(NotificationEvent::ReleasePublished, ['customer' => $this->customer, 'data' => ['release.version' => '2.1', 'release.channel' => 'stable', 'release.notes' => 'n']]);

    expect($captured)->toHaveCount(0)
        ->and(OutboundMessage::query()->where('channel', MessageChannel::Mail->value)->where('status', 'sent')->count())->toBe(0);
});

it('requires the one-click marker in the POST body', function () {
    $url = $this->signer->oneClickUrl(ContactPreference::TYPE_CUSTOMER, $this->customer->getKey(), NotificationCategory::Product, 'en');

    $this->post($url)->assertStatus(400);
    $this->get($url)->assertRedirect();

    expect(ContactPreference::query()->count())->toBe(0);
});

it('does not let a one-click token close a mandatory category', function () {
    $token = decrypt_forged_token();

    expect($this->signer->resolve($token))->toBeNull();
});

it('lets the page toggle manageable categories and never writes mandatory ones', function () {
    $url = $this->signer->pageUrl(ContactPreference::TYPE_CUSTOMER, $this->customer->getKey(), 'en');

    $this->post($url, ['subscribe' => ['marketing' => '1', 'billing' => '0', 'security' => '0']])->assertOk()->assertSee('saved', false);

    $service = app(ContactPreferenceService::class);

    expect($service->isSubscribed(ContactPreference::TYPE_CUSTOMER, $this->customer->getKey(), NotificationCategory::Product))->toBeFalse()
        ->and($service->isSubscribed(ContactPreference::TYPE_CUSTOMER, $this->customer->getKey(), NotificationCategory::Marketing))->toBeTrue()
        ->and(ContactPreference::query()->pluck('category')->map->value->sort()->values()->all())->toBe(['marketing', 'product'])
        ->and(ContactPreference::query()->where('category', 'marketing')->value('consent_source'))->toBe('preference_page');

    expect($service->set(ContactPreference::TYPE_CUSTOMER, $this->customer->getKey(), NotificationCategory::Billing, false, 'x'))->toBeFalse();
});

it('keeps transactional mail flowing after the customer unsubscribes from everything', function () {
    $captured = commsCaptureMail();
    $service = app(ContactPreferenceService::class);

    foreach (ContactPreferenceService::MANAGEABLE as $category) {
        $service->set(ContactPreference::TYPE_CUSTOMER, $this->customer->getKey(), $category, false, 'test');
    }

    app(NotificationDispatcher::class)->dispatch(NotificationEvent::PaymentFailed, ['customer' => $this->customer, 'data' => ['customer.name' => 'X', 'payment.amount' => '1', 'reason' => 'declined']]);

    expect($captured)->toHaveCount(1);
});

/** Zorunlu kategoriye (faturalama) yönelik, geçerli şifreli ama izin verilmeyen bir jeton üretir. */
function decrypt_forged_token(): string
{
    return Crypt::encryptString(json_encode(['t' => 'customer', 'i' => 1, 'c' => 'billing', 'l' => 'en']));
}

it('refuses to resend a product message to a recipient who has since unsubscribed', function () {
    Queue::fake();
    $message = OutboundMessage::factory()->status(MessageStatus::Failed)->create([
        'event' => NotificationEvent::ReleasePublished->value,
        'category' => NotificationCategory::Product,
        'recipient_type' => Recipient::TYPE_CUSTOMER,
        'recipient_id' => $this->customer->getKey(),
    ]);
    $actor = User::factory()->owner()->create();

    app(ContactPreferenceService::class)->set(ContactPreference::TYPE_CUSTOMER, $this->customer->getKey(), NotificationCategory::Product, false, 'test');

    expect(fn () => app(MessageResender::class)->resend($message, $actor))
        ->toThrow(ValidationException::class);

    expect(OutboundMessage::query()->count())->toBe(1);
});

it('does not let the same failed message be resent twice', function () {
    Queue::fake();
    $message = OutboundMessage::factory()->status(MessageStatus::Failed)->create([
        'event' => NotificationEvent::ReleasePublished->value,
        'category' => NotificationCategory::Product,
        'recipient_type' => Recipient::TYPE_CUSTOMER,
        'recipient_id' => $this->customer->getKey(),
    ]);
    $actor = User::factory()->owner()->create();

    app(MessageResender::class)->resend($message, $actor);

    expect(fn () => app(MessageResender::class)->resend($message, $actor))->toThrow(ValidationException::class)
        ->and(OutboundMessage::query()->count())->toBe(2);
});

it('refuses to resend a message to an administrator account that has since been deactivated', function () {
    Queue::fake();
    $recipient = User::factory()->owner()->create(['is_active' => false]);
    $message = OutboundMessage::factory()->status(MessageStatus::Failed)->create([
        'event' => NotificationEvent::ReleasePublished->value,
        'category' => NotificationCategory::Product,
        'recipient_type' => Recipient::TYPE_USER,
        'recipient_id' => $recipient->getKey(),
    ]);

    expect(fn () => app(MessageResender::class)->resend($message, User::factory()->owner()->create()))->toThrow(ValidationException::class);
});

<?php

use App\Livewire\Support\LookupForm;
use App\Livewire\Support\TicketForm;
use App\Models\Support\Ticket;
use App\Services\Api\Turnstile\TurnstileVerifier;
use App\Services\Support\Portal\PortalTurnstile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
    Carbon::setTestNow('2026-12-07 07:00:00');
});

afterEach(fn () => Carbon::setTestNow());

function submitTicketForm(string $token = ''): Testable
{
    $component = Livewire::test(TicketForm::class)->set([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'subject' => 'Lisans etkinleştirme hatası',
        'body' => 'Etkinleştirme sırasında hata alıyorum, yardımcı olur musunuz?',
        'consent' => true,
        'turnstileToken' => $token,
    ]);

    Carbon::setTestNow(now()->addSeconds(10));

    return $component->call('submit');
}

/** Turnstile anahtarlarını, API'nin kullandığı TEK yapılandırma yoluyla açar. */
function enableTurnstile(): void
{
    config(['api.turnstile.enabled' => true, 'api.turnstile.site_key' => 'site-key', 'api.turnstile.secret_key' => 'secret-key', 'app.url' => 'https://desk.example.test']);
}

it('reads Turnstile keys from the single api.turnstile configuration', function () {
    // Destek formu, API ile ortak tek yapılandırma yolunu kullanır; yol dolu ve eksiksiz olmalıdır.
    expect(array_keys(config('api.turnstile')))->toContain('enabled', 'site_key', 'secret_key', 'fail_mode')
        ->and(config('support.portal'))->toHaveKey('require_turnstile');

    enableTurnstile();

    expect(app(PortalTurnstile::class)->siteKey())->toBe('site-key')
        ->and(app(TurnstileVerifier::class)->enabled())->toBeTrue();
});

it('verifies the Turnstile token on the contact form and rejects an invalid one', function () {
    enableTurnstile();
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])]);

    submitTicketForm('bad-token')->assertHasErrors('form');
    expect(Ticket::query()->count())->toBe(0);
});

it('accepts the contact form when Cloudflare confirms the token for our hostname', function () {
    enableTurnstile();
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true, 'hostname' => 'desk.example.test'])]);

    submitTicketForm('good-token')->assertHasNoErrors();
    expect(Ticket::query()->count())->toBe(1);
    Http::assertSent(fn ($request) => $request['response'] === 'good-token' && $request['secret'] === 'secret-key');
});

it('rejects a missing token and a token for a foreign hostname', function () {
    enableTurnstile();
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true, 'hostname' => 'evil.example'])]);

    submitTicketForm('')->assertHasErrors('form');
    submitTicketForm('foreign')->assertHasErrors('form');
    expect(Ticket::query()->count())->toBe(0);
});

it('fails closed when Cloudflare is unreachable', function () {
    enableTurnstile();
    Http::fake(['challenges.cloudflare.com/*' => Http::response('', 503)]);

    submitTicketForm('token')->assertHasErrors('form');
    expect(Ticket::query()->count())->toBe(0);
});

it('closes the form in production when Turnstile is not configured', function () {
    config(['support.portal.require_turnstile' => true, 'api.turnstile.enabled' => false]);

    expect(app(PortalTurnstile::class)->misconfigured())->toBeTrue();

    submitTicketForm()->assertHasErrors('form');
    expect(Ticket::query()->count())->toBe(0);
});

it('lets the form work without Turnstile in local and test environments', function () {
    config(['support.portal.require_turnstile' => false, 'api.turnstile.enabled' => false]);

    submitTicketForm()->assertHasNoErrors();
    expect(Ticket::query()->count())->toBe(1);
});

it('protects the lookup form with the same verification', function () {
    enableTurnstile();
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);
    Queue::fake();

    Carbon::setTestNow(now()->addSeconds(10));
    Livewire::test(LookupForm::class)->set('email', 'ada@example.com')->set('turnstileToken', 'nope')->call('submit')->assertSet('sent', true);

    Queue::assertNothingPushed();
});

<?php

use App\Enums\Licensing\ActivationStatus;
use App\Events\Monitoring\InstallationSeen;
use App\Models\Installation;
use App\Models\LicenseActivation;
use App\Services\Licensing\ActivationService;
use App\Services\Licensing\Events\LicenseSharingSuspected;
use App\Services\Licensing\RequestContext;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class);

beforeEach(fn () => $this->bootLicenseServer());
afterEach(fn () => $this->shutdownLicenseServer());

it('activates idempotently without opening a second activation row', function () {
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];

    $first = $this->answer('activate', $body);
    $second = $this->answer('activate', $body);

    expect($first['status'])->toBe('active')->and($second['status'])->toBe('active')
        ->and(LicenseActivation::query()->count())->toBe(1)
        ->and(LicenseActivation::query()->first()->activation_count)->toBe(1);
});

it('never binds on check and answers domain mismatch for an unbound domain', function () {
    $license = $this->makeLicense();

    $payload = $this->answer('check', ['key' => $license->key, 'domain' => 'erp.example.test']);

    expect($payload['status'])->toBe('domain_mismatch')->and(LicenseActivation::query()->count())->toBe(0);
});

it('treats domains case-insensitively but echoes the requested spelling', function () {
    $license = $this->makeLicense();
    $this->answer('activate', ['key' => $license->key, 'domain' => 'ERP.Example.TEST']);

    $payload = $this->answer('check', ['key' => $license->key, 'domain' => 'erp.example.test']);

    expect($payload['status'])->toBe('active')
        ->and($payload['domain'])->toBe('erp.example.test')
        ->and(LicenseActivation::query()->count())->toBe(1)
        ->and(LicenseActivation::query()->value('domain'))->toBe('erp.example.test');
});

it('honours the activation slot limit', function () {
    $license = $this->makeLicense(['max_activations' => 2]);

    $statuses = collect(['a.example.test', 'b.example.test', 'c.example.test'])
        ->map(fn (string $domain) => $this->answer('activate', ['key' => $license->key, 'domain' => $domain])['status']);

    expect($statuses->all())->toBe(['active', 'active', 'domain_mismatch']);
});

it('refuses a domain that is already actively bound to another license', function () {
    $first = $this->makeLicense();
    $second = $this->makeLicense();
    $this->answer('activate', ['key' => $first->key, 'domain' => 'erp.example.test']);

    $payload = $this->answer('activate', ['key' => $second->key, 'domain' => 'erp.example.test']);

    expect($payload['status'])->toBe('domain_mismatch');
});

it('turns a lost unique race into a domain mismatch', function () {
    $first = $this->makeLicense();
    $second = $this->makeLicense();
    $armed = true;

    // Servis kontrolünü geçtikten sonra, kendi kaydı yazılmadan hemen önce başka bir lisansın aynı alan adını
    // bağlaması simüle edilir: yalnız veritabanındaki unique sütun son savunma olarak yarışı yakalar.
    LicenseActivation::creating(function (LicenseActivation $activation) use (&$armed, $first, $second): void {
        if (! $armed || $activation->license_id !== $second->getKey()) {
            return;
        }

        $armed = false;
        LicenseActivation::factory()->create(['license_id' => $first->getKey(), 'domain' => 'erp.example.test']);
        $armed = true;
    });

    try {
        $result = app(ActivationService::class)->bind($second, 'erp.example.test', new RequestContext('r', '127.0.0.1'));
    } finally {
        $armed = false;
    }

    expect($result)->toBeNull()
        ->and(LicenseActivation::query()->where('license_id', $second->getKey())->exists())->toBeFalse();
});

it('reactivates a released binding and counts the second activation', function () {
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];
    $this->answer('activate', $body);
    LicenseActivation::query()->update(['status' => ActivationStatus::Released, 'released_at' => now()]);

    expect($this->answer('check', $body)['status'])->toBe('domain_mismatch')
        ->and($this->answer('activate', $body)['status'])->toBe('active');

    $activation = LicenseActivation::query()->sole();

    expect($activation->activation_count)->toBe(2)
        ->and($activation->status)->toBe(ActivationStatus::Active)
        ->and($activation->released_at)->toBeNull();
});

it('creates an installation on first activation and reuses it afterwards', function () {
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];

    $this->answer('activate', $body);
    $this->answer('activate', $body);

    $installation = Installation::query()->sole();

    expect($installation->customer_id)->toBe($license->customer_id)
        ->and($installation->domain)->toBe('erp.example.test')
        ->and(LicenseActivation::query()->sole()->installation_id)->toBe($installation->getKey());
});

it('links an existing unbound installation of the customer instead of creating one', function () {
    $license = $this->makeLicense();
    $existing = $license->customer->installations()->create(['label' => 'Main', 'domain' => 'erp.example.test']);

    $this->answer('activate', ['key' => $license->key, 'domain' => 'erp.example.test']);

    expect(Installation::query()->count())->toBe(1)
        ->and(LicenseActivation::query()->sole()->installation_id)->toBe($existing->getKey());
});

it('raises a sharing alert once enough distinct domains were rejected', function () {
    Event::fake([LicenseSharingSuspected::class]);
    config(['licensing.defaults.sharing_alert_threshold' => 3]);
    $license = $this->makeLicense();
    $this->answer('activate', ['key' => $license->key, 'domain' => 'one.example.test']);

    // Eşiği aşan ek reddedilen alan adları uyarıyı yeniden tetiklemez.
    foreach (['two.example.test', 'three.example.test', 'four.example.test', 'five.example.test', 'six.example.test'] as $domain) {
        $this->answer('activate', ['key' => $license->key, 'domain' => $domain]);
    }

    Event::assertDispatchedTimes(LicenseSharingSuspected::class, 1);
});

it('suspends the license automatically on sharing when the option is on', function () {
    config(['licensing.defaults.sharing_alert_threshold' => 2, 'licensing.defaults.auto_suspend_on_sharing' => true]);
    $license = $this->makeLicense();
    $this->answer('activate', ['key' => $license->key, 'domain' => 'one.example.test']);

    $this->answer('activate', ['key' => $license->key, 'domain' => 'two.example.test']);
    $this->answer('activate', ['key' => $license->key, 'domain' => 'three.example.test']);

    expect($license->fresh()->status->value)->toBe('suspended')
        ->and($license->fresh()->status_reason)->toBe('system:sharing_detected');
});

it('tells monitoring about every call of an active installation', function () {
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];
    $this->answer('activate', $body);

    Event::fake([InstallationSeen::class]);
    $this->answer('check', $body);

    Event::assertDispatched(InstallationSeen::class, fn ($event): bool => $event->endpoint === 'check');
});

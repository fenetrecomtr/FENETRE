<?php

use App\Enums\Licensing\ModuleRequestStatus;
use App\Models\LicenseModule;
use App\Models\LicenseModuleRequest;
use App\Services\Licensing\Events\LicenseModuleRequested;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class);

beforeEach(function () {
    $this->bootLicenseServer();
    config(['licensing.defaults.purchase_url' => 'https://store.example.test/buy']);
    $this->license = $this->makeLicense();
    $this->domain = 'erp.example.test';
    $this->answer('activate', ['key' => $this->license->key, 'domain' => $this->domain]);
});
afterEach(fn () => $this->shutdownLicenseServer());

function moduleBody(object $test, string $module): array
{
    return ['key' => $test->license->key, 'domain' => $test->domain, 'module' => $module];
}

it('opens a request for a known active module and returns a tagged purchase url', function () {
    Event::fake([LicenseModuleRequested::class]);
    $this->makeModule('hr');

    $payload = $this->answer('module/request', moduleBody($this, 'hr'));

    expect($payload['status'])->toBe('active')
        ->and($payload['action'])->toBe('module/request')
        ->and($payload['url'])->toStartWith('https://store.example.test/buy?')
        ->and($payload['url'])->toContain('module=hr')->toContain('license='.$this->license->public_id)
        ->and($payload['url'])->not->toContain($this->license->key)
        ->and(LicenseModuleRequest::query()->count())->toBe(1);

    Event::assertDispatched(LicenseModuleRequested::class);
});

it('increments the open request instead of creating another one', function () {
    $this->makeModule('hr');

    $this->answer('module/request', moduleBody($this, 'hr'));
    $this->answer('module/request', moduleBody($this, 'hr'));
    $this->answer('module/request', moduleBody($this, 'hr'));

    $request = LicenseModuleRequest::query()->sole();

    expect($request->request_count)->toBe(3)->and($request->status)->toBe(ModuleRequestStatus::Open);
});

it('opens a fresh request once the previous one was closed', function () {
    $this->makeModule('hr');
    $this->answer('module/request', moduleBody($this, 'hr'));
    LicenseModuleRequest::query()->update(['status' => ModuleRequestStatus::Declined]);

    $this->answer('module/request', moduleBody($this, 'hr'));

    expect(LicenseModuleRequest::query()->count())->toBe(2);
});

it('opens no request and gives no url for unknown, inactive or already owned modules', function () {
    $this->makeModule('kiosk', active: false);
    $owned = $this->makeModule('project');
    $this->attachToPlan($this->license->plan, [$owned]);

    foreach (['unknown_module', 'kiosk', 'project'] as $module) {
        $payload = $this->answer('module/request', moduleBody($this, $module));

        expect($payload)->not->toHaveKey('url')->and($payload['status'])->toBe('active');
    }

    expect(LicenseModuleRequest::query()->count())->toBe(0);
});

it('still opens the request but omits the url when no purchase url is configured or it is not https', function (?string $url) {
    config(['licensing.defaults.purchase_url' => $url]);
    $this->makeModule('hr');

    $payload = $this->answer('module/request', moduleBody($this, 'hr'));

    expect($payload)->not->toHaveKey('url')->and(LicenseModuleRequest::query()->count())->toBe(1);
})->with([null, '', 'http://store.example.test/buy', 'ftp://store.example.test']);

it('answers inactive licenses without a module or url and opens nothing', function () {
    $this->makeModule('hr');
    $this->license->forceFill(['status' => 'suspended'])->save();

    $payload = $this->answer('module/request', moduleBody($this, 'hr'));

    expect($payload['status'])->toBe('suspended')->and($payload)->not->toHaveKeys(['url', 'module'])
        ->and(LicenseModuleRequest::query()->count())->toBe(0);
});

it('reports an unbound domain as a mismatch', function () {
    $this->makeModule('hr');

    $payload = $this->answer('module/request', ['key' => $this->license->key, 'domain' => 'other.example.test', 'module' => 'hr']);

    expect($payload['status'])->toBe('domain_mismatch');
});

it('includes a granted module in the next check', function () {
    $module = $this->makeModule('hr');
    $this->answer('module/request', moduleBody($this, 'hr'));

    DB::transaction(function () use ($module) {
        LicenseModule::factory()->create(['license_id' => $this->license->getKey(), 'module_id' => $module->getKey()]);
        LicenseModuleRequest::query()->update(['status' => ModuleRequestStatus::Granted]);
    });

    expect($this->answer('check', ['key' => $this->license->key, 'domain' => $this->domain])['entitlements'])->toBe(['hr']);
});

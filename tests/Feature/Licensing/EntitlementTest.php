<?php

use App\Models\LicenseModule;
use App\Services\Licensing\EntitlementResolver;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class);

beforeEach(fn () => $this->bootLicenseServer());
afterEach(fn () => $this->shutdownLicenseServer());

it('combines plan modules, grants and denies into a sorted unique list', function () {
    $hr = $this->makeModule('hr');
    $kiosk = $this->makeModule('kiosk');
    $project = $this->makeModule('project');
    $license = $this->makeLicense();
    $this->attachToPlan($license->plan, [$project, $hr]);
    LicenseModule::factory()->create(['license_id' => $license->getKey(), 'module_id' => $kiosk->getKey()]);
    LicenseModule::factory()->deny()->create(['license_id' => $license->getKey(), 'module_id' => $project->getKey()]);

    expect($license->entitlementKeys())->toBe(['hr', 'kiosk']);
});

it('ignores exceptions that have expired or not started yet', function () {
    $granted = $this->makeModule('hr');
    $future = $this->makeModule('kiosk');
    $past = $this->makeModule('project');
    $license = $this->makeLicense();
    LicenseModule::factory()->create(['license_id' => $license->getKey(), 'module_id' => $granted->getKey(), 'starts_at' => now()->subDay(), 'expires_at' => now()->addDay()]);
    LicenseModule::factory()->create(['license_id' => $license->getKey(), 'module_id' => $future->getKey(), 'starts_at' => now()->addDay()]);
    LicenseModule::factory()->create(['license_id' => $license->getKey(), 'module_id' => $past->getKey(), 'expires_at' => now()->subMinute()]);

    expect(app(EntitlementResolver::class)->keysFor($license))->toBe(['hr']);
});

it('drops inactive and deleted modules and never sends core', function () {
    $core = $this->makeModule('core');
    $inactive = $this->makeModule('hr', active: false);
    $deleted = $this->makeModule('kiosk');
    $live = $this->makeModule('project');
    $license = $this->makeLicense();
    $this->attachToPlan($license->plan, [$core, $inactive, $deleted, $live]);
    $deleted->delete();

    expect($license->entitlementKeys())->toBe(['project']);
});

it('reflects a plan change on the very next check', function () {
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];
    $this->answer('activate', $body);

    expect($this->answer('check', $body)['entitlements'])->toBe([]);

    $this->attachToPlan($license->plan, [$this->makeModule('hr')]);

    expect($this->answer('check', $body)['entitlements'])->toBe(['hr']);
});

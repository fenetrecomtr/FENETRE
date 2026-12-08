<?php

use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseEndpoint;
use App\Models\LicenseCheckLog;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class);

beforeEach(fn () => $this->bootLicenseServer());
afterEach(fn () => $this->shutdownLicenseServer());

it('writes exactly one row per call with outcome, status and the answered request id', function () {
    $license = $this->makeLicense();
    $payload = $this->answer('activate', ['key' => $license->key, 'domain' => 'erp.example.test']);

    $log = LicenseCheckLog::query()->sole();

    expect($log->endpoint)->toBe(LicenseEndpoint::Activate)
        ->and($log->outcome)->toBe(CheckOutcome::Active)
        ->and($log->http_status)->toBe(200)
        ->and($log->request_id)->toBe($payload['request_id'])
        ->and($log->license_id)->toBe($license->getKey())
        ->and($log->activation_id)->not->toBeNull()
        ->and($log->domain)->toBe('erp.example.test')
        ->and($log->key_hash)->toBe(hash('sha256', $license->key))
        ->and($log->duration_ms)->toBeInt()
        ->and($log->public_id)->toHaveLength(26);
});

it('logs failures too with the matching outcome', function () {
    $license = $this->makeLicense();
    $this->callLicense('check', ['key' => $license->key])->assertStatus(422);
    $this->callLicense('check', ['key' => 'AAAAA-AAAAA-AAAAA-AAAAA-AAAAA', 'domain' => 'erp.example.test'])->assertOk();
    $this->callLicense('check', ['key' => $license->key, 'domain' => 'erp.example.test'])->assertOk();

    expect(LicenseCheckLog::query()->orderBy('id')->pluck('outcome')->map->value->all())
        ->toBe(['validation_failed', 'invalid', 'domain_mismatch']);
});

it('logs a signing outage as such', function () {
    $license = $this->makeLicense();
    unlink($this->keysDirectory.'/'.$this->signingKey->kid.'.pem');

    $this->callLicense('check', ['key' => $license->key, 'domain' => 'erp.example.test'])->assertStatus(503);

    expect(LicenseCheckLog::query()->sole()->outcome)->toBe(CheckOutcome::SigningUnavailable);
});

it('never stores the raw key in any column of any table', function () {
    $license = $this->makeLicense();
    $this->answer('activate', ['key' => $license->key, 'domain' => 'erp.example.test']);
    $this->callLicense('check', ['key' => $license->key.'x', 'domain' => 'erp.example.test']);

    foreach (['license_check_logs', 'license_activations', 'activity_log'] as $table) {
        expect(json_encode(DB::table($table)->get()))->not->toContain($license->key);
    }
});

it('does not write the key into the activity log of the license', function () {
    $license = $this->makeLicense();
    $license->update(['notes' => 'changed']);

    expect(json_encode(DB::table('activity_log')->get()))
        ->not->toContain($license->key)->not->toContain($license->key_hash);
});

it('cleans and truncates the user agent and keeps control characters out', function () {
    $license = $this->makeLicense();
    $this->callLicense('check', ['key' => $license->key, 'domain' => 'erp.example.test'], ['User-Agent' => "Agent\x01/1.0 ".str_repeat('x', 400)]);

    $agent = LicenseCheckLog::query()->sole()->user_agent;

    expect(mb_strlen($agent))->toBe(255)->and($agent)->not->toMatch('/[\x00-\x1F]/');
});

it('records a valid client version only', function () {
    $license = $this->makeLicense();
    $this->callLicense('check', ['key' => $license->key, 'domain' => 'erp.example.test', 'version' => '1.2.3']);
    $this->callLicense('check', ['key' => $license->key, 'domain' => 'erp.example.test', 'version' => 'weird']);

    expect(LicenseCheckLog::query()->orderBy('id')->pluck('client_version')->all())->toBe(['1.2.3', null]);
});

it('is append-only', function () {
    $log = LicenseCheckLog::factory()->create();

    expect(fn () => $log->update(['ip' => '10.0.0.1']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);
});

it('prunes rows beyond the retention period only', function () {
    config(['licensing.check_log_retention_days' => 90]);
    LicenseCheckLog::factory()->create(['created_at' => now()->subDays(91)]);
    $kept = LicenseCheckLog::factory()->create(['created_at' => now()->subDays(89)]);

    $this->artisan('model:prune', ['--model' => [LicenseCheckLog::class]])->assertSuccessful();

    expect(LicenseCheckLog::query()->pluck('id')->all())->toBe([$kept->getKey()]);
});

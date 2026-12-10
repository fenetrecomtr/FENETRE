<?php

use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseEndpoint;
use App\Models\LicenseCheckLog;
use App\Services\Licensing\KeyRotation\TrustedKeySet;
use App\Services\Licensing\Release\DownloadLinkIssuer;
use App\Services\Licensing\Release\ReleasePackageSigner;
use App\Services\Licensing\Release\ReleasePublisher;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\Feature\Licensing\Update\UpdateScenario;

uses(UpdateScenario::class);

beforeEach(function () {
    $this->bootScenario();
    $this->release = $this->publishRelease('1.1.0');
});
afterEach(fn () => $this->shutdownScenario());

/** Yeni bir indirme bağlantısı alır (her çağrıda yeni `grant`). */
function newLink(object $test): string
{
    return $test->updateAnswer('update/download', window: 300)['url'];
}

it('streams the package with signed headers; the body matches the signed digest and the detached signature verifies', function () {
    $payload = $this->updateAnswer('update/download', window: 300);

    $response = $this->get($payload['url'])->assertOk();
    $body = $response->streamedContent();

    expect(hash('sha256', $body))->toBe($payload['sha256'])
        ->and(strlen($body))->toBe($payload['size'])
        ->and($response->headers->get('Content-Type'))->toBe('application/zip')
        ->and($response->headers->get('Content-Disposition'))->toBe('attachment; filename="1.1.0.zip"')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('X-Package-Sha256'))->toBe($payload['sha256'])
        ->and($response->headers->get('X-Package-Signature-Kid'))->toBe($this->signingKey->kid)
        ->and(openssl_verify(
            ReleasePackageSigner::message('1.1.0', $payload['sha256']),
            base64_decode($response->headers->get('X-Package-Signature')),
            $this->signingKey->public_key_pem,
            OPENSSL_ALGO_SHA256,
        ))->toBe(1);

    expect((new ZipArchive)->open($this->packageDirectory.'/1.1.0.zip'))->toBeTrue()
        ->and($body)->toBe(file_get_contents($this->packageDirectory.'/1.1.0.zip'));
});

it('writes a download log with the release and license', function () {
    $this->get(newLink($this))->assertOk()->streamedContent();

    $log = LicenseCheckLog::query()->where('endpoint', LicenseEndpoint::UpdatePackage)->firstOrFail();

    expect($log->outcome)->toBe(CheckOutcome::Active)
        ->and($log->release_id)->toBe($this->release->getKey())
        ->and($log->license_id)->toBe($this->license->getKey())
        ->and($log->http_status)->toBe(200);
});

it('rejects a tampered, unsigned or wrongly-targeted link with 403', function (Closure $mutate) {
    $url = $mutate(newLink($this));

    $this->get($url)->assertForbidden()->assertJsonPath('error.code', 'invalid_download_link');
})->with([
    'changed grant' => fn (string $url) => preg_replace('/grant=[0-9A-Z]+/', 'grant=01ARZ3NDEKTSV4RRFFQ69G5FAV', $url),
    'stripped signature' => fn (string $url) => preg_replace('/&signature=[^&]+/', '', $url),
    'extended expiry' => fn (string $url) => preg_replace('/expires=\d+/', 'expires='.(time() + 86400), $url),
    'swapped license' => fn (string $url) => preg_replace('#/([0-9A-Z]{26})\?#', '/01ARZ3NDEKTSV4RRFFQ69G5FAV?', $url),
]);

it('rejects a link without a grant id even when it is correctly signed', function () {
    $url = URL::temporarySignedRoute(DownloadLinkIssuer::ROUTE, now()->addMinutes(5), [
        'release' => $this->release->public_id,
        'license' => $this->license->public_id,
    ]);

    $this->get($url)->assertForbidden();
});

it('rejects an expired link', function () {
    $url = newLink($this);

    $this->travel(16)->minutes();

    $this->get($url)->assertForbidden()->assertJsonPath('error.code', 'invalid_download_link');
});

it('limits a link to a few uses', function () {
    $url = newLink($this);

    foreach (range(1, DownloadLinkIssuer::MAX_USES) as $attempt) {
        $this->get($url)->assertOk()->streamedContent();
    }

    $this->get($url)->assertForbidden()->assertJsonPath('error.code', 'invalid_download_link');
    $this->get(newLink($this))->assertOk();
});

it('stops serving a withdrawn release even to a previously issued link', function () {
    $url = newLink($this);

    app(ReleasePublisher::class)->withdraw($this->release, 'regression');

    $this->get($url)->assertNotFound()->assertJsonPath('error.code', 'not_found');
});

it('refuses the download once the license is no longer active', function (array $state) {
    $url = newLink($this);

    $this->license->forceFill($state)->save();

    $this->get($url)->assertForbidden()->assertJsonPath('error.code', 'invalid_download_link');
    expect(LicenseCheckLog::query()->where('endpoint', LicenseEndpoint::UpdatePackage)->latest('id')->first()->outcome)->toBe(CheckOutcome::LinkInvalid);
})->with([
    'suspended' => [['status' => 'suspended']],
    'revoked' => [['status' => 'revoked']],
    'expired' => [['expires_at' => now()->subMinute()]],
]);

it('refuses the download when the domain binding was released after the link was issued', function () {
    $url = newLink($this);

    $this->activation->forceFill(['status' => 'released'])->save();

    $this->get($url)->assertForbidden();
});

it('limits package downloads per license per hour', function () {
    config(['licensing.limits.package_per_hour' => 2]);

    $this->get(newLink($this))->assertOk()->streamedContent();
    $this->get(newLink($this))->assertOk()->streamedContent();
    $this->get(newLink($this))->assertStatus(429)->assertHeader('Retry-After');

    expect(LicenseCheckLog::query()->where('endpoint', LicenseEndpoint::UpdatePackage)->latest('id')->first()->outcome)->toBe(CheckOutcome::RateLimited);
});

it('hands the transfer to the web server when an internal location is configured', function () {
    config(['licensing.download.accel_redirect' => '/internal-releases/']);

    $response = $this->get(newLink($this))->assertOk();

    expect($response->headers->get('X-Accel-Redirect'))->toBe('/internal-releases/1.1.0/1.1.0.zip')
        ->and($response->getContent())->toBe('');
});

it('rejects the wrong method on the package path and unsigned links', function () {
    $this->postJson('/'.config('licensing.route_prefix').'/update/package/'.$this->release->public_id.'/'.$this->license->public_id)->assertStatus(405);
    $this->get('/'.config('licensing.route_prefix').'/update/package/'.str_repeat('A', 26).'/'.str_repeat('B', 26))->assertForbidden();
});

it('answers not found for a signed link that points to an unknown package', function () {
    $link = URL::temporarySignedRoute(DownloadLinkIssuer::ROUTE, now()->addMinutes(5), [
        'release' => str_repeat('A', 26),
        'license' => $this->license->public_id,
        'grant' => (string) Str::ulid(),
    ]);

    $this->get($link)->assertNotFound();
});

it('keeps the detached signature verifiable through the trusted key set', function () {
    expect(app(ReleasePackageSigner::class)->verify($this->release))->toBeTrue()
        ->and(app(TrustedKeySet::class)->trusts($this->signingKey))->toBeTrue();
});

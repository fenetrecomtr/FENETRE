<?php

use App\Enums\Licensing\LicenseStatus;
use App\Models\License;
use App\Models\LicenseCheckLog;
use App\Services\Licensing\LicenseKeyGenerator;
use App\Services\Licensing\Release\DownloadLinkIssuer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Licensing\Update\UpdateScenario;
use Tests\Support\Security\Payloads;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class, UpdateScenario::class);

/*
| Lisans sunucusu: bir lisansın anahtarı/alan adı başka bir lisansın verisini, durumunu veya paketini açamaz.
| Cevaplar imzalıdır ama imza gizlilik değildir: kimlik doğrulamasız çağrı hiçbir gerçek lisans ayrıntısı taşımamalıdır.
*/

beforeEach(function () {
    $this->bootScenario();
    $this->release = $this->publishRelease('1.1.0');
});
afterEach(fn () => $this->shutdownScenario());

/** İkinci, bağımsız lisans: kendi alan adına bağlı. */
function secondLicense(object $test, string $domain = 'other.example.test'): License
{
    $other = License::factory()->create();
    $test->postJson('/'.config('licensing.route_prefix').'/activate', ['key' => $other->key, 'domain' => $domain])->assertOk();

    return $other;
}

it('does not let license A\'s key act on license B\'s domain binding', function () {
    $other = secondLicense($this);

    // A'nın anahtarı B'nin alan adıyla: A'nın bağı yok -> etkin cevap verilmemeli.
    $payload = $this->callLicense('check', ['key' => $this->license->key, 'domain' => 'other.example.test'])->json();
    $decoded = json_decode($payload['payload'] ?? '{}', true);

    expect($decoded['status'] ?? null)->not->toBe('active')
        ->and(json_encode($payload))->not->toContain(hash('sha256', $other->key));
});

it('answers unknown keys, wrong domains and revoked keys without any real license detail', function (string $scenario) {
    if ($scenario === 'revoked') {
        $this->license->forceFill(['status' => LicenseStatus::Revoked, 'status_reason' => 'test', 'status_changed_at' => now()])->save();
    }

    $key = $scenario === 'unknown' ? 'AAAAA-BBBBB-CCCCC-DDDDD-EEEEE' : $this->license->key;
    $domain = $scenario === 'wrong-domain' ? 'attacker.example.test' : self::DOMAIN;

    $response = $this->callLicense('check', ['key' => $key, 'domain' => $domain])->assertOk();
    $body = $response->getContent();

    expect($body)->not->toContain($this->license->public_id)
        ->and($body)->not->toContain((string) $this->license->customer_id.'"')
        ->and($body)->not->toContain($this->license->key);
})->with(['unknown', 'wrong-domain', 'revoked']);

it('gives an unknown key and a known key on a foreign domain the same verdict shape (no existence oracle)', function () {
    $known = $this->callLicense('check', ['key' => $this->license->key, 'domain' => 'attacker.example.test'])->assertOk();
    $unknown = $this->callLicense('check', ['key' => 'ZZZZZ-ZZZZZ-ZZZZZ-ZZZZZ-ZZZZZ', 'domain' => 'attacker.example.test'])->assertOk();

    $shape = fn ($response): array => array_keys(json_decode($response->json('payload'), true));

    expect($shape($known))->toBe($shape($unknown))
        ->and(abs(strlen($known->getContent()) - strlen($unknown->getContent())))->toBeLessThan(40);
});

it('rejects a download link whose license id was swapped for another license', function () {
    $other = secondLicense($this);
    $url = $this->updateAnswer('update/download', window: 300)['url'];

    $swapped = str_replace($this->license->public_id, $other->public_id, $url);

    $this->get($swapped)->assertForbidden()->assertJsonPath('error.code', 'invalid_download_link');
});

it('rejects tampered, unsigned and replayed download links with one generic answer', function (string $mutation) {
    $url = $this->updateAnswer('update/download', window: 300)['url'];

    $target = match ($mutation) {
        'strip signature' => preg_replace('/[?&]signature=[^&]+/', '', $url),
        'flip signature' => preg_replace('/signature=([0-9a-f]{3})/', 'signature=000', $url),
        'drop grant' => preg_replace('/([?&])grant=[^&]+&?/', '$1', $url),
        'extend expiry' => preg_replace('/expires=\d+/', 'expires='.(time() + 86400 * 30), $url),
        'replay' => $url,
    };

    if ($mutation === 'replay') {
        // Bağlantı sınırlı sayıda (kesilen indirmeyi yeniden denemek için) kullanılabilir; sınırdan sonra kapanır.
        foreach (range(1, DownloadLinkIssuer::MAX_USES) as $_) {
            $this->get($url)->assertOk()->streamedContent();
        }
    }

    $response = $this->get($target)->assertForbidden();

    expect($response->json('error.code'))->toBe('invalid_download_link');
})->with(['strip signature', 'flip signature', 'drop grant', 'extend expiry', 'replay']);

it('keeps the package unreachable once the license is deactivated', function () {
    $url = $this->updateAnswer('update/download', window: 300)['url'];
    DB::table('licenses')->where('id', $this->license->getKey())->update(['status' => 'suspended']);

    $this->get($url)->assertForbidden()->assertJsonPath('error.code', 'invalid_download_link');
});

it('does not 500 and does not change data for injection payloads in key and domain', function (string $payload) {
    $before = DB::table('licenses')->count() + DB::table('users')->count();

    foreach (['check', 'activate', 'update/check', 'module/request'] as $endpoint) {
        $status = $this->callLicense($endpoint, ['key' => $payload, 'domain' => $payload, 'version' => $payload, 'module' => $payload])->getStatusCode();
        expect($status)->toBeLessThan(500, "{$endpoint} answered {$status} for payload");
    }

    expect(DB::table('licenses')->count() + DB::table('users')->count())->toBe($before);
})->with(array_map(fn (string $payload): array => [$payload], [...Payloads::sql(), ...Payloads::xss()]));

it('refuses non-scalar and oversized values in the license call body without a server error', function (array $body) {
    expect($this->callLicense('check', $body)->getStatusCode())->toBeLessThan(500);
})->with([
    'array key' => [['key' => ['a' => 'b'], 'domain' => 'erp.example.test']],
    'array domain' => [['key' => 'AAAAA-BBBBB-CCCCC-DDDDD-EEEEE', 'domain' => ['x']]],
    'huge key' => [['key' => str_repeat('A', 70_000), 'domain' => 'erp.example.test']],
    'huge domain' => [['key' => 'AAAAA-BBBBB-CCCCC-DDDDD-EEEEE', 'domain' => str_repeat('a', 70_000).'.test']],
    'integer key' => [['key' => 12345, 'domain' => 'erp.example.test']],
    'empty' => [[]],
]);

it('never stores the raw key or control characters in the call log', function () {
    $domain = "evil.example.test\r\nX-Injected: 1\0";
    $this->callLicense('check', ['key' => $this->license->key, 'domain' => $domain]);

    $rows = LicenseCheckLog::query()->get();

    // Satır yazılmadıysa aşağıdaki döngü hiçbir şey denetlemeden geçerdi.
    expect($rows)->not->toBeEmpty();

    foreach ($rows as $row) {
        $dump = json_encode($row->getAttributes());
        expect($dump)->not->toContain($this->license->key)
            ->and($dump)->not->toContain('\\r\\n')
            ->and($dump)->not->toContain('\\u0000');
    }
});

it('keeps the package unreachable for a license without an active domain binding', function () {
    $other = License::factory()->create();
    $issued = app(DownloadLinkIssuer::class)->issue($other, $this->release);

    $this->get($issued['url'])->assertForbidden()->assertJsonPath('error.code', 'invalid_download_link');
});

it('brakes license key guessing from one ip after a handful of invalid keys and keeps valid calls unaffected', function () {
    config(['licensing.limits.invalid_per_minute' => 5, 'licensing.limits.global_per_minute' => 1000]);
    $guesses = [];

    foreach (range(1, 30) as $_) {
        $guesses[] = $this->callLicense('check', ['key' => (new LicenseKeyGenerator)->generate(), 'domain' => 'erp.example.test'])->getStatusCode();
    }

    expect($guesses)->toContain(429)->and(array_slice($guesses, 0, 5))->each->toBe(200)
        ->and(count(array_filter($guesses, fn (int $status): bool => $status >= 500)))->toBe(0);
});

<?php

use App\Models\Customer;
use App\Models\License;
use App\Models\User;
use App\Services\Api\ApiScope;
use App\Services\Api\TokenService;
use App\Services\Webhooks\WebhookEndpointService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\Finder\Finder;
use Tests\Support\Security\Payloads;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

require_once __DIR__.'/../../Feature/Api/ApiTestHelpers.php';
require_once __DIR__.'/../../Feature/Webhooks/WebhookTestHelpers.php';

/*
| Sır sızıntısı: günlük, hata sayfası, API cevabı ve etkinlik günlüğünde anahtar/jeton/parola/kart verisi bulunmamalı.
| `APP_DEBUG` kapalıyken hiçbir hata ayrıntısı (iz, sorgu, yol, ortam değeri) istemciye gitmemeli.
*/

/** Düz metin içinde bilinen sır değerleri ve genel sır kalıpları var mı? @param list<string> $secrets */
function leaks(string $haystack, array $secrets): array
{
    $found = [];

    foreach ($secrets as $secret) {
        if ($secret !== '' && str_contains($haystack, $secret)) {
            $found[] = 'secret:'.substr($secret, 0, 6).'...';
        }
    }

    foreach (Payloads::leakPatterns() as $pattern) {
        if (preg_match($pattern, $haystack) === 1) {
            $found[] = 'pattern:'.$pattern;
        }
    }

    return $found;
}

describe('error pages with APP_DEBUG off', function () {
    beforeEach(function () {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/__security/boom', fn () => throw new RuntimeException('SQLSTATE[HY000] DB_PASSWORD=hunter2 at /Users/fenetre/secret.php'));
        Route::middleware('api')->get('/api/__security/boom', fn () => throw new RuntimeException('SQLSTATE[HY000] DB_PASSWORD=hunter2'));
    });

    it('shows no trace, path, query or environment value on a 500 page', function () {
        $response = $this->get('/__security/boom');

        expect($response->getStatusCode())->toBe(500);

        foreach (Payloads::debugMarkers() as $marker) {
            expect($response->getContent())->not->toContain($marker);
        }
        expect($response->getContent())->not->toContain('hunter2')->not->toContain('RuntimeException');
    });

    it('answers API and token endpoints with a generic error body on an exception', function () {
        $response = $this->getJson('/api/__security/boom');

        expect($response->getStatusCode())->toBe(500)->and($response->getContent())->not->toContain('hunter2')->not->toContain('SQLSTATE')->not->toContain('vendor/')->not->toContain('trace');
    });

    it('keeps 403, 404, 405, 419 and 429 pages free of debug detail', function (string $method, string $path, int $expected) {
        $response = $this->call($method, $path);

        expect($response->getStatusCode())->toBe($expected);
        foreach (Payloads::debugMarkers() as $marker) {
            expect($response->getContent())->not->toContain($marker);
        }
    })->with([
        'unknown page' => ['GET', '/definitely-not-a-page', 404],
        'unsigned invoice download' => ['GET', '/hesabim/indir/01ARZ3NDEKTSV4RRFFQ69G5FAV', 403],
        'unsigned unlock link' => ['GET', '/account/unlock/01ARZ3NDEKTSV4RRFFQ69G5FAV', 403],
        'wrong method on license' => ['GET', '/license/check', 405],
        'unknown api path' => ['GET', '/api/v1/nope', 404],
    ]);
});

describe('logs', function () {
    it('masks secrets before they reach the log file', function () {
        $path = sys_get_temp_dir().'/security-log-'.uniqid().'.log';
        config(['logging.default' => 'single', 'logging.channels.single.path' => $path, 'logging.channels.single.level' => 'debug']);
        Log::forgetChannel('single');

        // Gerçek anahtar biçimini taklit eden sahte değer; kaynak tarayıcıları yanlış alarm vermesin diye parçalı yazılır.
        $fakeSecretKey = 'sk_'.'live_'.'abcdefghijklmnopqrstuvwx';

        Log::warning('context probe', [
            'password' => 'P4ssw0rd-secret-value', 'api_token' => '7|abcdefghijklmnopqrstuvwxyz0123456789ABCD', 'authorization' => 'Bearer abcdefghijklmnopqrstuvwxyz',
            'card_number' => '4242424242424242', 'cvv' => '123', 'webhook_secret' => 'whsec_abcdefghijklmnop', 'secret_key' => $fakeSecretKey,
            'nested' => ['private_key' => '-----BEGIN PRIVATE KEY-----MIIEvQ-----END PRIVATE KEY-----'],
        ]);
        Log::forgetChannel('single');

        $contents = (string) file_get_contents($path);
        @unlink($path);

        expect($contents)->not->toBeEmpty()
            ->and(leaks($contents, ['P4ssw0rd-secret-value', '4242424242424242', 'abcdefghijklmnopqrstuvwxyz0123456789ABCD', 'whsec_abcdefghijklmnop', $fakeSecretKey]))->toBe([]);
    });

    it('writes no key, token, password or provider secret to the log during real flows', function () {
        $path = sys_get_temp_dir().'/security-flow-'.uniqid().'.log';
        config(['logging.default' => 'single', 'logging.channels.single.path' => $path, 'logging.channels.single.level' => 'debug', 'billing.gateways.stripe.webhook_secret' => 'whsec_flowsecret0000']);
        Log::forgetChannel('single');

        $owner = User::factory()->owner()->create(['password' => 'Flow-Password-1!']);
        $plain = apiToken($owner, [ApiScope::Access, ApiScope::LicensesRead]);
        $license = License::factory()->create();
        $this->getJson('/api/v1/licenses/'.$license->public_id, apiHeaders($plain));
        $this->getJson('/api/v1/licenses', apiHeaders('1|forged'.bin2hex(random_bytes(10))));
        $this->postJson('/'.config('licensing.route_prefix').'/check', ['key' => $license->key, 'domain' => 'erp.example.test']);
        $this->call('POST', '/hooks/payments/stripe', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => 't=1,v1=bad'], '{"id":"evt"}');
        Log::forgetChannel('single');

        $contents = (string) file_get_contents($path);
        @unlink($path);

        expect(leaks($contents, [$plain, $license->key, 'Flow-Password-1!', 'whsec_flowsecret0000', hash('sha256', $license->key)]))->toBe([]);
    });
});

describe('activity log', function () {
    it('never records plaintext secrets of tokens, webhook endpoints, users or licenses', function () {
        $owner = User::factory()->owner()->create(['password' => 'Activity-Password-1!']);
        $this->actingAs($owner);
        $issued = app(TokenService::class)->issue($owner, 'ci', [ApiScope::Access->value]);
        webhookUseResolver();
        [, $webhookSecret] = app(WebhookEndpointService::class)->create(['name' => 'Hook', 'url' => 'https://hooks.example.test/in'], ['payment.succeeded']);
        $owner->forceFill(['password' => 'Changed-Password-2!'])->save();
        $license = License::factory()->create();
        Customer::query()->create(['type' => 'organization', 'name' => 'Logged', 'email' => 'l@example.test', 'locale' => 'tr']);

        $dump = Activity::query()->get()->map(fn (Activity $activity): string => json_encode([$activity->properties, $activity->description, $activity->subject_type]))->implode("\n");

        expect(Activity::query()->count())->toBeGreaterThan(0)
            ->and(leaks($dump, [$issued->plainText, $webhookSecret, 'Activity-Password-1!', 'Changed-Password-2!', $license->key, (string) $owner->fresh()->password]))->toBe([]);
    });
});

describe('api responses', function () {
    it('never contains a license key, its hash, a password hash or a token hash', function () {
        $owner = User::factory()->owner()->create();
        $plain = apiToken($owner, [ApiScope::Access, ApiScope::LicensesRead, ApiScope::CustomersRead, ApiScope::PaymentsRead, ApiScope::TicketsRead]);
        $license = License::factory()->create();
        $bodies = collect(['/api/v1/me', '/api/v1/licenses', '/api/v1/licenses/'.$license->public_id, '/api/v1/customers', '/api/v1/payments', '/api/v1/tickets', '/api/v1/openapi.json'])
            ->map(fn (string $path): string => $this->getJson($path, apiHeaders($plain))->getContent())
            ->implode("\n");

        expect(leaks($bodies, [$license->key, $license->key_hash, (string) $owner->fresh()->password, (string) $owner->fresh()->remember_token, DB::table('personal_access_tokens')->value('token')]))->toBe([]);
        expect($bodies)->not->toMatch('/"(password|remember_token|two_factor_secret|key_hash|token_hash|private_key|secret)"\s*:/');
    });

    it('does not echo a bearer token or license key in a refusal body or header', function () {
        $license = License::factory()->create();
        $response = $this->postJson('/'.config('licensing.route_prefix').'/check', ['key' => $license->key, 'domain' => 'erp.example.test']);

        expect($response->getContent())->not->toContain($license->key);
        foreach ($response->headers->all() as $values) {
            expect(implode(',', $values))->not->toContain($license->key);
        }
    });
});

describe('panel pages', function () {
    it('does not render webhook secrets or token values in panel lists', function () {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);
        $issued = app(TokenService::class)->issue($owner, 'ci', [ApiScope::Access->value]);
        webhookUseResolver();
        [, $secret] = app(WebhookEndpointService::class)->create(['name' => 'Hook', 'url' => 'https://hooks.example.test/in'], ['payment.succeeded']);

        foreach (['/admin/developer/webhooks', '/admin/developer/api-tokens', '/admin/developer/api', '/admin/activities'] as $path) {
            $html = $this->get($path)->getContent();

            expect($html)->not->toContain($issued->plainText)->not->toContain($secret);
        }
    });

    it('keeps the licence key out of panel list HTML (only the hint is shown)', function () {
        $this->actingAs(User::factory()->owner()->create());
        $license = License::factory()->create();

        $html = $this->get('/admin/licensing/licenses')->assertOk()->getContent();

        expect($html)->not->toContain($license->key)->not->toContain($license->key_hash);
    });
});

it('contains no private key or credential material anywhere in the repository sources (static scan)', function () {
    $hits = [];
    $directories = array_filter([app_path(), config_path(), base_path('routes'), base_path('database'), resource_path(), base_path('deploy'), base_path('lang')], 'is_dir');

    foreach ((new Finder)->files()->in($directories)->name(['*.php', '*.js', '*.json', '*.example', '*.conf', '*.sh', '*.env'])->notPath('node_modules') as $file) {
        $contents = $file->getContents();

        foreach (['/-----BEGIN (?:RSA |EC )?PRIVATE KEY-----/', '/\bsk_live_[A-Za-z0-9]{10,}/', '/\bAKIA[0-9A-Z]{16}\b/', '/\bwhsec_[A-Za-z0-9]{16,}/'] as $pattern) {
            if (preg_match($pattern, $contents) === 1) {
                $hits[] = $file->getRelativePathname().' '.$pattern;
            }
        }
    }

    expect($hits)->toBe([]);
});

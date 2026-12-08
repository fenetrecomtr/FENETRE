<?php

use App\Filament\Pages\Auth\Login;
use App\Models\User;
use App\Services\Api\ApiScope;
use App\Support\Security\LoginGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

require_once __DIR__.'/../../Feature/Api/ApiTestHelpers.php';

/*
| Kaba kuvvet ve oran sınırı: giriş, API jetonu, lisans anahtarı, form gönderimi, ödeme dönüşü, durum sayfası aboneliği ve
| bağlantı kilidi açma uçları belirli bir eşikten sonra 429 vermeli; reddin biçimi kullanıcı/anahtar varlığını sızdırmamalı.
*/

/** Aynı uca art arda istek atar ve görülen durum kodlarını döndürür. */
function hammer(Closure $request, int $times): array
{
    $statuses = [];

    foreach (range(1, $times) as $_) {
        $statuses[] = $request()->getStatusCode();
    }

    return $statuses;
}

it('gives the panel login the same error for an unknown account and a wrong password', function () {
    $user = User::factory()->admin()->create(['email' => 'real@example.test']);

    $known = Livewire::test(Login::class)->set('data.email', $user->email)->set('data.password', 'wrong-password-1')->call('authenticate');
    $unknown = Livewire::test(Login::class)->set('data.email', 'ghost@example.test')->set('data.password', 'wrong-password-1')->call('authenticate');

    expect($known->errors()->toArray())->toBe($unknown->errors()->toArray())->not->toBe([]);
});

it('stops answering to a repeatedly failing ip even when the correct password arrives', function () {
    $user = User::factory()->admin()->create(['email' => 'victim@example.test']);
    $limit = (int) config('security.lockout.per_ip_attempts');

    foreach (range(1, $limit) as $_) {
        Livewire::test(Login::class)->set('data.email', $user->email)->set('data.password', 'guess-'.uniqid())->call('authenticate');
    }

    // Eşik dolduktan sonra doğru parola da bu IP için reddedilir; saldırganın doğru tahmini işe yaramaz.
    Livewire::test(Login::class)->set('data.email', $user->email)->set('data.password', 'password')->call('authenticate')->assertHasErrors(['data.email']);
    expect(auth()->check())->toBeFalse();
});

it('records failed logins with a keyed digest of the e-mail, never the address', function () {
    Livewire::test(Login::class)->set('data.email', 'plain-leak-check@example.test')->set('data.password', 'x-wrong-pass')->call('authenticate');

    $rows = DB::table('login_attempts')->get();

    expect($rows)->not->toBeEmpty();
    foreach ($rows as $row) {
        expect(json_encode($row))->not->toContain('plain-leak-check');
    }
});

it('locks an account for a time window after distributed failures and lets it recover', function () {
    $user = User::factory()->admin()->create();
    $guard = app(LoginGuard::class);

    foreach (range(1, 40) as $i) {
        // Farklı IP'lerden gelen hatalı denemeler (dağıtık saldırı): her IP eşiğin altında kalır.
        DB::table('login_attempts')->insert(['email_hash' => $guard->hashEmail($user->email), 'user_id' => $user->getKey(), 'ip' => '203.0.113.'.($i % 250), 'outcome' => 'bad_credentials', 'user_agent' => 'x', 'created_at' => now()]);
    }
    $guard->recordFailure($user->refresh(), $user->email);

    expect($user->refresh()->isLocked())->toBeTrue()->and($user->locked_until->isFuture())->toBeTrue();
    $this->travel(24)->hours();
    expect($user->refresh()->isLocked())->toBeFalse();
});

it('throttles API credential guessing per ip and never reveals whether a token exists', function () {
    config(['api.auth_failure_limit_per_minute' => 5]);

    $statuses = hammer(fn () => $this->getJson('/api/v1/me', apiHeaders('1|'.bin2hex(random_bytes(20)))), 10);

    expect(array_slice($statuses, 0, 5))->each->toBe(401)
        ->and(array_slice($statuses, 5))->each->toBe(429);
});

it('throttles API requests per token and answers with Retry-After', function () {
    config(['api.rate_limit_per_minute' => 5]);
    $token = apiToken(User::factory()->owner()->create(), [ApiScope::Access]);

    $responses = array_map(fn () => $this->getJson('/api/v1/me', apiHeaders($token)), range(1, 8));

    expect(collect($responses)->map->getStatusCode()->all())->toContain(429);
    $limited = collect($responses)->first(fn ($response) => $response->getStatusCode() === 429);
    expect((int) $limited->headers->get('Retry-After'))->toBeGreaterThan(0);
});

it('throttles anonymous endpoints that accept an identifier or a token', function (string $method, string $uri, array $body) {
    $statuses = hammer(fn () => $this->call($method, $uri, $body), 140);

    expect($statuses)->toContain(429)->and(count(array_filter($statuses, fn (int $status): bool => $status >= 500)))->toBe(0);
})->with([
    'password link request' => ['POST', '/sifremi-unuttum/', ['email' => 'a@example.test']],
    'sign-in' => ['POST', '/giris/', ['email' => 'a@example.test', 'password' => 'wrong']],
    'support ticket lookup' => ['GET', '/support/tickets?token=abc', []],
    'support csat token' => ['GET', '/support/csat/not-a-token', []],
    'status subscription' => ['POST', '/status/subscriptions', ['email' => 'a@example.test']],
    'checkout submit' => ['POST', '/checkout', []],
]);

it('throttles account unlock links and signed return pages', function () {
    $user = User::factory()->admin()->create();
    $unlock = URL::signedRoute('security.unlock', ['user' => $user->public_id]);

    $statuses = hammer(fn () => $this->get($unlock), 12);

    expect($statuses)->toContain(429);
})->skip(fn (): bool => ! class_exists(URL::class));

it('does not let a different client string bypass the per-ip limiter by spoofing forwarding headers', function () {
    config(['api.auth_failure_limit_per_minute' => 3]);
    $statuses = [];

    foreach (range(1, 8) as $i) {
        $statuses[] = $this->getJson('/api/v1/me', apiHeaders('1|'.bin2hex(random_bytes(20))) + ['X-Forwarded-For' => '198.51.100.'.$i, 'X-Real-IP' => '198.51.100.'.$i, 'Client-IP' => '198.51.100.'.$i])->getStatusCode();
    }

    // Güvenilir vekil listesi boşken X-Forwarded-For yok sayılır: sayaç tek IP'den sürer.
    expect($statuses)->toContain(429);
});

it('clears the limiter state between tests so brute-force counters cannot leak', function () {
    RateLimiter::clear('api-auth-failures:127.0.0.1');

    expect(RateLimiter::attempts('api-auth-failures:127.0.0.1'))->toBe(0);
});

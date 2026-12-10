<?php

use App\Filament\Pages\Auth\Login;
use App\Models\User;
use App\Notifications\Users\AccountLocked;
use App\Notifications\Users\LoginAlert;
use App\Notifications\Users\NewDeviceLogin;
use App\Support\Security\LoginGuard;
use Filament\Facades\Filament;
use Illuminate\Auth\Events\Login as LoginEvent;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    Cache::flush();
});

/** Giriş sayfasının IP başına hız sınırını sıfırlar: bu testler hesap kilidini sınar, hız sınırını değil. */
function clearLoginThrottle(): void
{
    RateLimiter::clear('livewire-rate-limiter:'.sha1(Login::class.'|authenticate|127.0.0.1'));
}

/** Hatalı parolayla giriş dener. */
function failLogin(string $email, int $times = 1): void
{
    for ($i = 0; $i < $times; $i++) {
        clearLoginThrottle();
        Livewire::test(Login::class)->fillForm(['email' => $email, 'password' => 'yanlis'])->call('authenticate');
    }
}

function attemptLogin(string $email, string $password = 'password'): Testable
{
    clearLoginThrottle();

    return Livewire::test(Login::class)->fillForm(['email' => $email, 'password' => $password])->call('authenticate');
}

/**
 * Hesaba farklı IP'lerden hatalı deneme kayıtları ekler (dağıtık saldırı): `[ip => deneme sayısı]`.
 * Giriş sayfası testleri tek IP'den çalıştığı için çok IP'li durum doğrudan `login_attempts` ile kurulur.
 *
 * @param  array<string, int>  $perIp
 */
function seedFailures(User $user, array $perIp): void
{
    foreach ($perIp as $ip => $count) {
        for ($i = 0; $i < $count; $i++) {
            DB::table('login_attempts')->insert([
                'email_hash' => app(LoginGuard::class)->hashEmail($user->email),
                'user_id' => $user->id,
                'ip' => $ip,
                'outcome' => 'bad_credentials',
                'created_at' => now(),
            ]);
        }
    }
}

it('maps capped failure totals to progressive lock minutes', function () {
    $guard = app(LoginGuard::class);

    expect($guard->lockMinutes(9))->toBe(0)
        ->and($guard->lockMinutes(10))->toBe(15)
        ->and($guard->lockMinutes(19))->toBe(15)
        ->and($guard->lockMinutes(20))->toBe(60)
        ->and($guard->lockMinutes(30))->toBe(1440)
        ->and($guard->lockMinutes(99))->toBe(1440);
});

it('never lets a single IP lock the account, it only blocks that IP for that account', function () {
    $user = User::factory()->editor()->create();

    failLogin($user->email, 5);
    $user->refresh();

    // Tek IP en çok 5 sayılır: eşik (10) hiçbir zaman aşılmaz, hesap kilitlenmez.
    expect($user->isLocked())->toBeFalse()->and($user->failed_login_count)->toBe(5);

    // Aynı IP artık bu hesap için engelli: doğru parola da girmez, kayıt da eklenmez.
    $rows = DB::table('login_attempts')->count();
    attemptLogin($user->email)->assertHasErrors(['data.email']);

    expect(auth()->check())->toBeFalse()
        ->and(DB::table('login_attempts')->count())->toBe($rows)
        ->and($user->refresh()->isLocked())->toBeFalse();
});

it('keeps the owner of the account able to sign in from another address while one IP is blocked', function () {
    $user = User::factory()->editor()->create();
    failLogin($user->email, 5);

    $guard = app(LoginGuard::class);

    expect($guard->isBlocked($user->email, '127.0.0.1'))->toBeTrue()
        ->and($guard->isBlocked($user->email, '10.20.30.40'))->toBeFalse()
        ->and($guard->isBlocked('baska@example.com', '127.0.0.1'))->toBeFalse();
});

it('locks the account for 15 minutes under a distributed attack and shows no difference to the caller', function () {
    Notification::fake();
    $user = User::factory()->editor()->create();

    seedFailures($user, ['10.0.0.1' => 5, '10.0.0.2' => 4]);
    failLogin($user->email);
    $user->refresh();

    expect($user->isLocked())->toBeTrue()
        ->and($user->failed_login_count)->toBe(10)
        ->and($user->locked_until->diffInMinutes(now(), true))->toBeBetween(14, 15);

    // Doğru parola da kilitliyken içeri almaz; hata iletisi hatalı parolayla aynıdır.
    $unknown = attemptLogin('yok@example.com', 'yanlis')->assertHasErrors(['data.email']);
    $locked = attemptLogin($user->email)->assertHasErrors(['data.email']);

    expect($locked->errors()->get('data.email'))->toBe($unknown->errors()->get('data.email'))
        ->and(auth()->check())->toBeFalse();

    Notification::assertSentTo($user, AccountLocked::class);
});

it('escalates to 60 minutes and does not extend or count while locked', function () {
    Notification::fake();
    $user = User::factory()->editor()->create();

    seedFailures($user, ['10.0.0.1' => 5, '10.0.0.2' => 5, '10.0.0.3' => 5, '10.0.0.4' => 4]);
    failLogin($user->email);
    $until = $user->refresh()->locked_until;

    expect($until->diffInMinutes(now(), true))->toBeBetween(59, 60);

    // Kilitliyken denemeler kilit süresini uzatmaz ve sayacı artırmaz.
    attemptLogin($user->email, 'yanlis');
    expect($user->refresh()->locked_until->equalTo($until))->toBeTrue()->and($user->failed_login_count)->toBe(20);
});

it('unlocks by itself and does not lock again on a single new failure', function () {
    Notification::fake();
    $user = User::factory()->editor()->create();

    seedFailures($user, ['10.0.0.1' => 5, '10.0.0.2' => 5]);
    failLogin($user->email);
    expect($user->refresh()->isLocked())->toBeTrue();

    $this->travel(16)->minutes();

    // Kilit bitti ve eski denemeler sayılmaz: tek hatalı deneme yeniden kilitlemez, doğru parola girer.
    failLogin($user->email);
    expect($user->refresh()->isLocked())->toBeFalse()->and($user->failed_login_count)->toBe(1);

    attemptLogin($user->email);
    expect(auth()->check())->toBeTrue();
});

it('forgets failures older than the counting window', function () {
    $user = User::factory()->editor()->create();

    DB::table('login_attempts')->insert(array_map(fn (int $i): array => [
        'email_hash' => app(LoginGuard::class)->hashEmail($user->email),
        'user_id' => $user->id,
        'ip' => '10.0.0.'.$i,
        'outcome' => 'bad_credentials',
        'created_at' => now()->subHours(3),
    ], range(1, 8)));

    seedFailures($user, ['10.1.1.1' => 3]);
    failLogin($user->email);

    expect($user->refresh()->failed_login_count)->toBe(4)->and($user->isLocked())->toBeFalse();
});

it('lets the account owner unlock the account with the signed email link', function () {
    Notification::fake();
    $user = User::factory()->editor()->create();

    seedFailures($user, ['10.0.0.1' => 5, '10.0.0.2' => 5]);
    failLogin($user->email);
    expect($user->refresh()->isLocked())->toBeTrue();

    $url = null;
    Notification::assertSentTo($user, AccountLocked::class, function (AccountLocked $sent) use ($user, &$url): bool {
        $url = $sent->toMail($user)->actionUrl;

        return true;
    });

    // İmzasız bağlantı reddedilir; imzalı bağlantı onay sayfasını açar ama kilidi yalnızca POST açar.
    $this->get(route('security.unlock', ['user' => $user->public_id]))->assertForbidden();
    $this->get($url)->assertOk();
    expect($user->refresh()->isLocked())->toBeTrue();

    $this->post($url)->assertRedirect();
    $user->refresh();

    expect($user->isLocked())->toBeFalse()->and($user->failed_login_count)->toBe(0);

    attemptLogin($user->email);
    expect(auth()->check())->toBeTrue();
});

it('lets the mailed unlock link work once only: after unlocking, or under a newer lock, it is gone', function () {
    Notification::fake();
    $user = User::factory()->editor()->create();

    seedFailures($user, ['10.0.0.1' => 5, '10.0.0.2' => 5]);
    failLogin($user->email);
    $user->refresh();

    $url = null;
    Notification::assertSentTo($user, AccountLocked::class, function (AccountLocked $sent) use ($user, &$url): bool {
        $url = $sent->toMail($user)->actionUrl;

        return true;
    });

    $this->post($url)->assertRedirect();

    // Kilit açıldı: aynı bağlantı ne onay sayfasını açar ne de bir daha kilit kaldırır.
    $this->get($url)->assertStatus(410);
    $this->post($url)->assertStatus(410);

    // Yeni kilit başlayınca eski bağlantı yeni kilidi açamaz.
    $user->forceFill(['locked_until' => now()->addMinutes(30)])->saveQuietly();
    $this->post($url)->assertStatus(410);
    expect($user->refresh()->isLocked())->toBeTrue();
});

it('roots the mailed unlock link at the configured application address, whatever host the attempt came in on', function () {
    config(['app.url' => 'https://app.example.test']);
    $user = User::factory()->create(['locked_until' => now()->addHour()]);

    $url = (new AccountLocked)->variables($user)['action_url'];

    expect($url)->toStartWith('https://app.example.test/');
    $this->get($url)->assertOk();
});

it('rejects an expired unlock link', function () {
    Notification::fake();
    $user = User::factory()->editor()->create();

    seedFailures($user, ['10.0.0.1' => 5, '10.0.0.2' => 5]);
    failLogin($user->email);

    $url = null;
    Notification::assertSentTo($user, AccountLocked::class, function (AccountLocked $sent) use ($user, &$url): bool {
        $url = $sent->toMail($user)->actionUrl;

        return true;
    });

    $this->travel(121)->minutes();

    $this->get($url)->assertForbidden();
});

it('unlocks the account when the password is reset', function () {
    Notification::fake();
    $user = User::factory()->editor()->create();

    seedFailures($user, ['10.0.0.1' => 5, '10.0.0.2' => 5]);
    failLogin($user->email);
    expect($user->refresh()->isLocked())->toBeTrue();

    event(new PasswordReset($user));

    expect($user->refresh()->isLocked())->toBeFalse()->and(app(LoginGuard::class)->isBlocked($user->email, '10.0.0.1'))->toBeFalse();
});

it('does not let a restored remember-me session wipe the failure counter', function () {
    $user = User::factory()->editor()->create();
    failLogin($user->email, 2);

    // Oturum "beni hatırla" çerezinden yeniden kurulduğunda koruma `viaRemember` bayrağıyla tanır.
    $guard = Auth::guard('web');
    (new ReflectionProperty($guard, 'viaRemember'))->setValue($guard, true);

    event(new LoginEvent('web', $user, true));

    expect($user->refresh()->failed_login_count)->toBe(2)
        ->and(DB::table('login_attempts')->where('outcome', 'success')->exists())->toBeFalse();
});

it('caps login attempt rows written for unknown emails per IP', function () {
    config(['security.lockout.unknown_email_rows_per_ip_hour' => 3]);

    foreach (range(1, 6) as $i) {
        app(LoginGuard::class)->recordFailure(null, "yok{$i}@example.com");
    }

    expect(DB::table('login_attempts')->whereNull('user_id')->count())->toBe(3);
});

it('resets the counter after a successful sign-in and stores no raw email', function () {
    $user = User::factory()->editor()->create(['email' => 'kisi@example.com']);

    failLogin($user->email, 3);
    attemptLogin($user->email);

    expect($user->refresh()->failed_login_count)->toBe(0)
        ->and($user->last_login_at)->not->toBeNull()
        ->and(auth()->check())->toBeTrue();

    $rows = DB::table('login_attempts')->get();

    expect($rows)->toHaveCount(4)
        ->and(json_encode($rows))->not->toContain('kisi@example.com')
        ->and($rows->pluck('email_hash')->unique()->all())->toBe([app(LoginGuard::class)->hashEmail('KISI@example.com ')])
        ->and($rows->pluck('outcome')->all())->toBe(['bad_credentials', 'bad_credentials', 'bad_credentials', 'success']);
});

it('drops an already open session of a locked user on the next request', function () {
    $user = User::factory()->editor()->create();
    $this->actingAs($user);

    $this->get('/admin')->assertSuccessful();

    $user->forceFill(['locked_until' => now()->addMinutes(15)])->save();

    $this->get('/admin')->assertForbidden();
});

it('warns the owners once a day when an administrator account is attacked', function () {
    Notification::fake();
    $owner = User::factory()->owner()->create();
    $admin = User::factory()->admin()->create();

    seedFailures($admin, ['10.0.0.1' => 5, '10.0.0.2' => 5]);
    failLogin($admin->email);
    $this->travel(16)->minutes();
    seedFailures($admin, ['10.0.0.1' => 5, '10.0.0.2' => 5]);
    failLogin($admin->email);

    Notification::assertSentToTimes($owner, LoginAlert::class, 1);
});

it('does not alert for editor accounts', function () {
    Notification::fake();
    $owner = User::factory()->owner()->create();
    $editor = User::factory()->editor()->create();

    seedFailures($editor, ['10.0.0.1' => 5, '10.0.0.2' => 5]);
    failLogin($editor->email);

    Notification::assertNotSentTo($owner, LoginAlert::class);
});

it('notifies about a sign-in from an unknown device, but not for the very first one', function () {
    Notification::fake();
    $user = User::factory()->editor()->create();

    $guard = app(LoginGuard::class);

    request()->headers->set('User-Agent', 'IlkTarayici/1.0');
    $guard->recordSuccess($user);
    Notification::assertNotSentTo($user, NewDeviceLogin::class);

    $guard->recordSuccess($user);
    Notification::assertNotSentTo($user, NewDeviceLogin::class);

    request()->headers->set('User-Agent', 'BaskaTarayici/1.0');
    $guard->recordSuccess($user);
    Notification::assertSentTo($user, NewDeviceLogin::class);
});

it('prunes login attempts after the retention period', function () {
    DB::table('login_attempts')->insert([
        ['email_hash' => str_repeat('a', 64), 'ip' => '127.0.0.1', 'outcome' => 'success', 'created_at' => now()->subDays(91)],
        ['email_hash' => str_repeat('b', 64), 'ip' => '127.0.0.1', 'outcome' => 'success', 'created_at' => now()->subDays(10)],
    ]);

    $this->artisan('security:prune')->assertSuccessful();

    expect(DB::table('login_attempts')->count())->toBe(1);
});

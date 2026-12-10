<?php

use App\Models\CustomerAccount;
use App\Models\User;
use App\Support\Panel\PanelPath;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Activitylog\Models\Activity;
use Tests\Support\Accounts;

beforeEach(function (): void {
    Notification::fake();
});

/** İki adımlı doğrulaması kurulu yönetici ve gizli anahtarı. */
function adminWithMfa(): array
{
    $secret = app(Google2FA::class)->generateSecretKey();
    $admin = User::factory()->admin()->create(['email' => 'yonetici@example.com']);
    $admin->saveAppAuthenticationSecret($secret);
    $admin->saveAppAuthenticationRecoveryCodes([bcrypt('kurtarma-kodu')]);

    return [$admin, $secret];
}

beforeEach(function (): void {
    $this->withHeader('Accept-Language', 'tr');
});

it('sends an administrator to the panel dashboard and records the sign-in', function (): void {
    $admin = User::factory()->owner()->create(['email' => 'yonetici@example.com']);
    $this->get(Accounts::path('login'));
    $before = session()->getId();

    Accounts::signIn($this, 'yonetici@example.com', 'password')->assertRedirect(PanelPath::url());

    expect(Auth::guard('web')->id())->toBe($admin->id)
        ->and(Auth::guard('customer')->check())->toBeFalse()
        ->and(session()->getId())->not->toBe($before)
        ->and($admin->refresh()->last_login_at)->not->toBeNull()
        ->and(Activity::query()->where('log_name', 'auth')->where('event', 'login')->count())->toBe(1);
});

it('honours an intended panel address only', function (): void {
    User::factory()->owner()->create(['email' => 'yonetici@example.com']);
    $this->withSession(['url.intended' => PanelPath::url('users')]);

    Accounts::signIn($this, 'yonetici@example.com', 'password')->assertRedirect(PanelPath::url('users'));
});

it('refuses accounts the panel refuses, with the same answer as a wrong password', function (Closure $user): void {
    $user();

    Accounts::signIn($this, 'yonetici@example.com', 'password')->assertSessionHasErrors(['email' => __('accounts.login.failed')]);

    expect(Auth::guard('web')->check())->toBeFalse();
})->with([
    'inactive' => fn () => User::factory()->owner()->inactive()->create(['email' => 'yonetici@example.com']),
    'locked' => fn () => User::factory()->owner()->create(['email' => 'yonetici@example.com'])->forceFill(['locked_until' => now()->addHour()])->save(),
    'deleted' => fn () => User::factory()->admin()->create(['email' => 'yonetici@example.com'])->delete(),
]);

it('records failed attempts in the panel login guard and blocks the address like the panel', function (): void {
    $admin = User::factory()->owner()->create(['email' => 'yonetici@example.com']);

    foreach (range(1, 5) as $attempt) {
        Accounts::signIn($this, 'yonetici@example.com', 'Yanlis-Parola-2026');
    }

    expect(DB::table('login_attempts')->where('user_id', $admin->id)->where('outcome', 'bad_credentials')->count())->toBe(5);

    $this->travel(2)->minutes();

    Accounts::signIn($this, 'yonetici@example.com', 'password')->assertSessionHasErrors(['email' => __('accounts.login.failed')]);
    expect(Auth::guard('web')->check())->toBeFalse();
});

it('asks for the second factor before signing an administrator in', function (): void {
    [$admin, $secret] = adminWithMfa();

    Accounts::signIn($this, 'yonetici@example.com', 'password')->assertRedirect(Accounts::url('two-factor', 'tr'));
    expect(Auth::guard('web')->check())->toBeFalse();

    $this->get(Accounts::path('two-factor'))->assertOk()->assertSee('autocomplete="one-time-code"', false);
    $this->post(Accounts::path('two-factor'), ['code' => '000000'])->assertSessionHasErrors('code');
    expect(Auth::guard('web')->check())->toBeFalse();

    $this->post(Accounts::path('two-factor'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])->assertRedirect(PanelPath::url());
    expect(Auth::guard('web')->id())->toBe($admin->id);
});

it('accepts a recovery code once', function (): void {
    [$admin] = adminWithMfa();
    Accounts::signIn($this, 'yonetici@example.com', 'password');

    $this->post(Accounts::path('two-factor'), ['recovery_code' => 'kurtarma-kodu'])->assertRedirect(PanelPath::url());

    expect(Auth::guard('web')->id())->toBe($admin->id)
        ->and($admin->refresh()->getAppAuthenticationRecoveryCodes() ?? [])->toBeEmpty();
});

it('drops the pending second step when it expires, the password changes or the account is disabled', function (Closure $break): void {
    [$admin, $secret] = adminWithMfa();
    Accounts::signIn($this, 'yonetici@example.com', 'password');

    $break($admin);

    $this->post(Accounts::path('two-factor'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])
        ->assertRedirect(Accounts::url('login', 'tr'));
    expect(Auth::guard('web')->check())->toBeFalse();
})->with([
    'expired' => fn () => test()->travel(11)->minutes(),
    'password changed' => fn (User $admin) => $admin->forceFill(['password' => 'Baska-Parola-2026'])->save(),
    'disabled' => fn (User $admin) => $admin->forceFill(['is_active' => false])->save(),
]);

it('limits second factor attempts', function (): void {
    [, $secret] = adminWithMfa();
    Accounts::signIn($this, 'yonetici@example.com', 'password');

    foreach (range(1, 6) as $attempt) {
        $this->post(Accounts::path('two-factor'), ['code' => '000000']);
    }

    $this->post(Accounts::path('two-factor'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])->assertSessionHasErrors('code');
    expect(Auth::guard('web')->check())->toBeFalse();
});

it('has no second step without a password step', function (): void {
    $this->get(Accounts::path('two-factor'))->assertRedirect(Accounts::url('login', 'tr'));
});

it('signs in the customer when only the customer password matches an address shared with an administrator', function (): void {
    User::factory()->owner()->create(['email' => 'ortak@example.com']);
    $account = CustomerAccount::factory()->create(['email' => 'ortak@example.com']);

    Accounts::signIn($this, 'ortak@example.com')->assertRedirect(Accounts::area('home'));

    expect(Auth::guard('customer')->id())->toBe($account->id)->and(Auth::guard('web')->check())->toBeFalse();
});

it('prefers the administrator over a customer account with the same address when the admin password matches', function (): void {
    $admin = User::factory()->owner()->create(['email' => 'ortak@example.com']);
    CustomerAccount::factory()->create(['email' => 'ortak@example.com']);

    Accounts::signIn($this, 'ortak@example.com', 'password')->assertRedirect(PanelPath::url());

    expect(Auth::guard('web')->id())->toBe($admin->id)->and(Auth::guard('customer')->check())->toBeFalse();
});

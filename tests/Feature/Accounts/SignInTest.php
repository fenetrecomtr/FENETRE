<?php

use App\Models\CustomerAccount;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Tests\Support\Accounts;

beforeEach(function (): void {
    Mail::fake();
    $this->withHeader('Accept-Language', 'tr');
});

it('signs a verified customer in, regenerates the session and links the record', function (): void {
    $customer = Accounts::customer(['email' => 'musteri@example.com']);
    $account = CustomerAccount::factory()->create(['email' => 'musteri@example.com']);
    $this->get(Accounts::path('login'));
    $before = session()->getId();

    Accounts::signIn($this, 'Musteri@Example.com')->assertRedirect(Accounts::area('home'));

    expect(Auth::guard('customer')->id())->toBe($account->id)
        ->and(Auth::guard('web')->check())->toBeFalse()
        ->and(session()->getId())->not->toBe($before)
        ->and($account->refresh()->customer_id)->toBe($customer->id)
        ->and($account->last_login_at)->not->toBeNull();
});

it('answers wrong password, unknown e-mail and passwordless account identically', function (): void {
    CustomerAccount::factory()->create(['email' => 'var@example.com']);
    CustomerAccount::factory()->withoutPassword()->create(['email' => 'parolasiz@example.com']);

    $messages = [];

    foreach (['var@example.com', 'yok@example.com', 'parolasiz@example.com'] as $email) {
        Accounts::signIn($this, $email, 'Yanlis-Parola-2026')->assertRedirect(Accounts::url('login'))->assertSessionHasErrors('email');
        $messages[] = session('errors')->first('email');
        $this->flushSession();
    }

    expect(array_unique($messages))->toHaveCount(1)
        ->and(Auth::guard('customer')->check())->toBeFalse();
});

it('keeps the e-mail but never the password after a failure', function (): void {
    Accounts::signIn($this, 'yok@example.com', 'Yanlis-Parola-2026');

    expect(old('email'))->toBe('yok@example.com')->and(old('password'))->toBeNull();
});

it('throttles repeated attempts for known and unknown addresses alike', function (string $email): void {
    CustomerAccount::factory()->create(['email' => 'var@example.com']);

    foreach (range(1, 5) as $attempt) {
        Accounts::signIn($this, $email, 'Yanlis-Parola-2026');
    }

    Accounts::signIn($this, $email)->assertSessionHasErrors('email');

    expect(Auth::guard('customer')->check())->toBeFalse()
        ->and(session('errors')->first('email'))->not->toBe(__('accounts.login.failed'));
})->with(['var@example.com', 'yok@example.com']);

it('ignores a filled honeypot', function (): void {
    CustomerAccount::factory()->create(['email' => 'var@example.com']);

    Accounts::signIn($this, 'var@example.com', extra: ['website' => 'x'])->assertSessionHasErrors('email');

    expect(Auth::guard('customer')->check())->toBeFalse();
});

it('sends an unverified account to the verification notice without the customer area', function (): void {
    Accounts::customer(['email' => 'yeni@example.com']);
    $account = CustomerAccount::factory()->unverified()->create(['email' => 'yeni@example.com']);

    Accounts::signIn($this, 'yeni@example.com')->assertRedirect(Accounts::url('verify', 'tr'));

    $this->get('/hesabim/')->assertRedirect(Accounts::url('verify', 'tr'));
    expect($account->refresh()->customer_id)->toBeNull();
});

it('returns to the intended customer page but never to another host or the panel', function (): void {
    CustomerAccount::factory()->create(['email' => 'var@example.com']);

    $this->get('/hesabim/faturalar/')->assertRedirect(Accounts::url('login', 'tr'));
    Accounts::signIn($this, 'var@example.com')->assertRedirect(url('/hesabim/faturalar/'));

    foreach (['https://evil.example/hesabim/', url('/admin/users'), '//evil.example', url('/hesabim.evil')] as $intended) {
        Auth::guard('customer')->logout();
        $this->flushSession();
        $this->withSession(['url.intended' => $intended]);

        Accounts::signIn($this, 'var@example.com')->assertRedirect(Accounts::area('home'));
    }
});

it('redirects a signed-in customer away from the sign-in screen', function (): void {
    $account = CustomerAccount::factory()->create();

    Accounts::actingAs($this, $account)->get(Accounts::path('login'))->assertRedirect(Accounts::area('home'));
});

it('logs out with CSRF-protected POST and tells the browser to drop its caches', function (): void {
    CustomerAccount::factory()->create(['email' => 'var@example.com']);
    Accounts::signIn($this, 'var@example.com');
    $before = session()->getId();

    $this->post(Accounts::path('logout'))
        ->assertRedirect(Accounts::url('login', 'tr'))
        ->assertHeader('Clear-Site-Data', '"cache", "storage"');

    expect(Auth::guard('customer')->check())->toBeFalse()->and(session()->getId())->not->toBe($before);
    $this->get('/hesabim/')->assertRedirect();
    $this->get(Accounts::path('logout'))->assertNotFound();
});

it('ends other sessions when the password changes', function (): void {
    $account = CustomerAccount::factory()->create(['email' => 'var@example.com']);
    Accounts::signIn($this, 'var@example.com');
    $this->get('/hesabim/')->assertOk();

    $account->forceFill(['password' => 'Baska-Parola-2026'])->save();
    Auth::forgetGuards();

    $this->get('/hesabim/')->assertRedirect();
});

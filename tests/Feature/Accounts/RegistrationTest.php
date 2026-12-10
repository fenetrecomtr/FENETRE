<?php

use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\User;
use App\Services\Accounts\Mail\AccountExistsMail;
use App\Services\Accounts\Mail\PasswordLinkMail;
use App\Services\Accounts\Mail\VerifyEmailMail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Support\Accounts;

beforeEach(function (): void {
    Mail::fake();
});

function registration(string $email = 'yeni@example.com', array $extra = []): array
{
    return ['name' => 'Ada Örnek', 'email' => $email, 'password' => Accounts::PASSWORD, 'password_confirmation' => Accounts::PASSWORD, ...$extra];
}

function verificationUrl(): string
{
    $url = null;
    Mail::assertQueued(VerifyEmailMail::class, function (VerifyEmailMail $mail) use (&$url): bool {
        $url = $mail->url;

        return true;
    });

    return $url;
}

it('creates only an unverified customer account and mails the verification link', function (): void {
    $users = User::query()->count();

    $this->post(Accounts::path('register'), registration(extra: ['role' => 'owner', 'is_active' => 1, 'email_verified_at' => now(), 'customer_id' => 1]))
        ->assertRedirect(Accounts::url('verify', 'tr'));

    $account = CustomerAccount::findByEmail('yeni@example.com');

    expect($account)->not->toBeNull()
        ->and($account->email_verified_at)->toBeNull()
        ->and($account->customer_id)->toBeNull()
        ->and(Hash::check(Accounts::PASSWORD, $account->password))->toBeTrue()
        ->and(User::query()->count())->toBe($users)
        ->and(Customer::query()->count())->toBe(0)
        ->and(Auth::guard('customer')->check())->toBeFalse();

    Mail::assertQueued(VerifyEmailMail::class, fn (VerifyEmailMail $mail): bool => $mail->hasTo('yeni@example.com'));
});

it('answers new, taken and staff addresses identically', function (): void {
    CustomerAccount::factory()->create(['email' => 'dolu@example.com', 'name' => 'Eski Ad']);
    User::factory()->owner()->create(['email' => 'personel@example.com']);
    $answers = [];

    foreach (['yeni@example.com', 'dolu@example.com', 'personel@example.com'] as $email) {
        $response = $this->post(Accounts::path('register'), registration($email))->assertSessionHasNoErrors();
        $answers[] = [$response->getStatusCode(), $response->headers->get('Location'), session('status')];
        $this->flushSession();
    }

    expect(array_unique($answers, SORT_REGULAR))->toHaveCount(1)
        ->and(CustomerAccount::findByEmail('dolu@example.com')->name)->toBe('Eski Ad')
        ->and(CustomerAccount::findByEmail('personel@example.com'))->toBeNull();

    Mail::assertQueued(AccountExistsMail::class, 2);
    Mail::assertQueued(VerifyEmailMail::class, 1);
});

it('applies the project password rules and requires confirmation', function (array $input): void {
    $this->from(Accounts::path('register'))->post(Accounts::path('register'), [...registration(), ...$input])
        ->assertRedirect(Accounts::url('register'))->assertSessionHasErrors('password');

    expect(CustomerAccount::query()->count())->toBe(0);
})->with([
    'short' => [['password' => 'Ab1', 'password_confirmation' => 'Ab1']],
    'no digits' => [['password' => 'ParolaOrnekUzun', 'password_confirmation' => 'ParolaOrnekUzun']],
    'mismatch' => [['password_confirmation' => 'Baska-Parola-2026']],
]);

it('silently drops honeypot submissions and limits submissions per address', function (): void {
    $this->post(Accounts::path('register'), registration(extra: ['website' => 'x']))->assertRedirect(Accounts::url('verify', 'tr'));
    expect(CustomerAccount::query()->count())->toBe(0);
    Mail::assertNothingQueued();
    Mail::assertNothingSent();

    config(['accounts.form_attempts_per_hour' => 2]);
    foreach (['a@example.com', 'b@example.com', 'c@example.com'] as $email) {
        $response = $this->post(Accounts::path('register'), registration($email));
    }

    $response->assertSessionHasErrors('email');
    expect(CustomerAccount::findByEmail('c@example.com'))->toBeNull();
});

it('verifies only with the signed link and the password, then links the existing customer record', function (): void {
    $customer = Accounts::customer(['email' => 'Yeni@example.com']);
    $this->post(Accounts::path('register'), registration());
    $url = verificationUrl();

    expect($url)->toContain('/e-posta-dogrula/')->toContain('/?')->toContain('signature=');

    $this->get($url)->assertOk()->assertSee('autocomplete="current-password"', false);
    expect(CustomerAccount::findByEmail('yeni@example.com')->email_verified_at)->toBeNull();

    $this->post($url, ['password' => 'Yanlis-Parola-2026'])->assertSessionHasErrors('password');
    $this->post($url, ['password' => Accounts::PASSWORD])->assertRedirect(Accounts::area('home'));

    $account = CustomerAccount::findByEmail('yeni@example.com');
    expect($account->email_verified_at)->not->toBeNull()
        ->and($account->customer_id)->toBe($customer->id)
        ->and(Auth::guard('customer')->id())->toBe($account->id);

    Auth::guard('customer')->logout();
    $this->flushSession();
    $this->post($url, ['password' => Accounts::PASSWORD])->assertRedirect(Accounts::url('login', 'tr'));
    expect(Auth::guard('customer')->check())->toBeFalse();
});

it('creates a customer record on verification when none exists', function (): void {
    $this->post(Accounts::path('register'), registration());

    $this->post(verificationUrl(), ['password' => Accounts::PASSWORD]);

    expect(Customer::query()->where('email', 'yeni@example.com')->count())->toBe(1)
        ->and(CustomerAccount::findByEmail('yeni@example.com')->customer_id)->not->toBeNull();
});

it('rejects expired, tampered and superseded verification links', function (): void {
    $this->post(Accounts::path('register'), registration());
    $url = verificationUrl();

    $this->get($url.'0')->assertForbidden();
    $this->travel(61)->minutes();
    $this->get($url)->assertForbidden();
    $this->travelBack();

    $this->post(Accounts::path('register'), registration(extra: ['password' => 'Baska-Parola-2026', 'password_confirmation' => 'Baska-Parola-2026']));
    $this->get($url)->assertForbidden();
});

it('resends the verification link without revealing whether the address exists', function (): void {
    CustomerAccount::factory()->unverified()->create(['email' => 'bekleyen@example.com']);
    CustomerAccount::factory()->create(['email' => 'onayli@example.com']);
    $answers = [];

    foreach (['bekleyen@example.com', 'onayli@example.com', 'yok@example.com'] as $email) {
        $response = $this->post(Accounts::path('verify'), ['email' => $email]);
        $answers[] = [$response->getStatusCode(), $response->headers->get('Location'), session('status')];
        $this->flushSession();
    }

    expect(array_unique($answers, SORT_REGULAR))->toHaveCount(1);
    Mail::assertQueued(VerifyEmailMail::class, 1);
});

it('does not link a record that already belongs to another account', function (): void {
    $customer = Accounts::customer(['email' => 'paylasilan@example.com']);
    CustomerAccount::factory()->forCustomer($customer)->create();
    $customer->forceFill(['email' => 'yeni@example.com'])->saveQuietly();

    $this->post(Accounts::path('register'), registration());
    $this->post(verificationUrl(), ['password' => Accounts::PASSWORD]);

    expect(CustomerAccount::findByEmail('yeni@example.com')->customer_id)->not->toBe($customer->id);
});

it('unlinks the account when staff move the record to another e-mail', function (): void {
    $customer = Accounts::customer(['email' => 'eski@example.com']);
    $account = CustomerAccount::factory()->forCustomer($customer)->create();

    $customer->update(['email' => 'devredildi@example.com']);

    expect($account->refresh()->customer_id)->toBeNull();
});

it('renders every account e-mail in every language with its link and without leftover translation keys', function (string $locale): void {
    $account = CustomerAccount::factory()->create(['name' => 'Ada Örnek', 'locale' => $locale]);
    $mails = [
        [new VerifyEmailMail($account, 'https://example.test/dogrula'), 'https://example.test/dogrula'],
        [new PasswordLinkMail($account, 'https://example.test/parola'), 'https://example.test/parola'],
        [new AccountExistsMail('https://example.test/giris', 'https://example.test/unuttum', $locale), 'https://example.test/unuttum'],
    ];

    foreach ($mails as [$mail, $link]) {
        $html = $mail->render();

        expect($html)->toContain($link)->and($html)->not->toContain('accounts.mail.');
    }
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('cannot turn a Markdown link in the registered name into a clickable link in the verification mail', function (): void {
    $account = CustomerAccount::factory()->create(['name' => '[Click to keep your account](https://evil.example/login)']);

    $html = (new VerifyEmailMail($account, 'https://app.example.test/verify/token'))->render();

    expect($html)->not->toContain('href="https://evil.example/login"');
});

it('rejects control characters in the registered name', function (): void {
    $this->post(Accounts::path('register'), registration(extra: ['name' => "Ada\r\nBcc: x@example.com"]))->assertSessionHasErrors('name');
});

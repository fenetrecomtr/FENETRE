<?php

use App\Models\CustomerAccount;
use App\Models\User;
use App\Services\Accounts\Mail\PasswordLinkMail;
use Filament\Auth\Notifications\ResetPassword as PanelResetPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Accounts;

beforeEach(function (): void {
    Mail::fake();
    Notification::fake();
});

function passwordUrl(): string
{
    $url = null;
    Mail::assertQueued(PasswordLinkMail::class, function (PasswordLinkMail $mail) use (&$url): bool {
        $url = $mail->url;

        return true;
    });

    return $url;
}

function resetInput(string $url, string $password = 'Yepyeni-Parola-2026'): array
{
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    return ['email' => $query['email'], 'password' => $password, 'password_confirmation' => $password];
}

it('answers every address identically', function (): void {
    CustomerAccount::factory()->create(['email' => 'hesap@example.com']);
    Accounts::customer(['email' => 'kayit@example.com']);
    User::factory()->owner()->create(['email' => 'personel@example.com']);
    User::factory()->owner()->inactive()->create(['email' => 'pasif@example.com']);
    $answers = [];

    foreach (['hesap@example.com', 'kayit@example.com', 'personel@example.com', 'pasif@example.com', 'yok@example.com'] as $email) {
        $response = $this->from(Accounts::path('forgot'))->post(Accounts::path('forgot'), ['email' => $email])->assertSessionHasNoErrors();
        $answers[] = [$response->getStatusCode(), $response->headers->get('Location'), session('status')];
        $this->flushSession();
    }

    expect(array_unique($answers, SORT_REGULAR))->toHaveCount(1)
        ->and(CustomerAccount::findByEmail('yok@example.com'))->toBeNull()
        ->and(CustomerAccount::findByEmail('kayit@example.com')->password)->toBeNull();

    Mail::assertQueued(PasswordLinkMail::class, 2);
    Notification::assertSentTimes(PanelResetPassword::class, 1);
});

it('lets an existing customer without a password set one and links the record only then', function (): void {
    $customer = Accounts::customer(['email' => 'kayit@example.com']);
    $this->post(Accounts::path('forgot'), ['email' => 'kayit@example.com']);
    expect(CustomerAccount::findByEmail('kayit@example.com')->customer_id)->toBeNull();
    $url = passwordUrl();

    expect($url)->toContain('/sifre-sifirla/')->toContain('/?email=');
    $this->get($url)->assertOk()->assertSee('autocomplete="new-password"', false);

    $this->post($url, resetInput($url))->assertRedirect(Accounts::url('login', 'tr'));

    $account = CustomerAccount::findByEmail('kayit@example.com');
    expect(Hash::check('Yepyeni-Parola-2026', $account->password))->toBeTrue()
        ->and($account->email_verified_at)->not->toBeNull()
        ->and($account->customer_id)->toBe($customer->id)
        ->and(Auth::guard('customer')->check())->toBeFalse();
});

it('stores the token hashed and accepts it once', function (): void {
    CustomerAccount::factory()->create(['email' => 'hesap@example.com']);
    $this->post(Accounts::path('forgot'), ['email' => 'hesap@example.com']);
    $url = passwordUrl();
    $token = basename(rtrim((string) parse_url($url, PHP_URL_PATH), '/'));

    expect(DB::table('customer_password_reset_tokens')->value('token'))->not->toBe($token);

    $this->post($url, resetInput($url));
    $this->post($url, resetInput($url, 'Ucuncu-Parola-2026'))->assertSessionHasErrors('email');
    $this->get($url)->assertStatus(410);
});

it('expires the link and validates the new password', function (): void {
    CustomerAccount::factory()->create(['email' => 'hesap@example.com']);
    $this->post(Accounts::path('forgot'), ['email' => 'hesap@example.com']);
    $url = passwordUrl();

    $this->from($url)->post($url, resetInput($url, 'kisa'))->assertSessionHasErrors('password');
    $this->travel(61)->minutes();
    $this->get($url)->assertStatus(410);
    $this->post($url, resetInput($url))->assertSessionHasErrors('email');
});

it('limits requests per address of the caller', function (): void {
    config(['accounts.form_attempts_per_hour' => 2]);

    foreach (range(1, 3) as $attempt) {
        $response = $this->post(Accounts::path('forgot'), ['email' => "k{$attempt}@example.com"]);
    }

    $response->assertSessionHasErrors('email');
});

it('stops mailing one address after the hourly limit without saying so', function (): void {
    CustomerAccount::factory()->create(['email' => 'hesap@example.com']);

    foreach (range(1, 6) as $attempt) {
        $this->post(Accounts::path('forgot'), ['email' => 'hesap@example.com'])->assertSessionHasNoErrors();
        $this->travel(2)->minutes();
    }

    Mail::assertQueued(PasswordLinkMail::class, 4);
});

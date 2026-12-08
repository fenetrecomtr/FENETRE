<?php

namespace App\Services\Accounts;

use App\Models\CustomerAccount;
use App\Models\User;
use App\Services\Accounts\Mail\AccountExistsMail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Timebox;
use SensitiveParameter;

/**
 * Kayıt: yalnız doğrulanmamış MÜŞTERİ hesabı açar (personel hesabı hiçbir yoldan oluşmaz, müşteri kaydı da doğrulamadan
 * önce açılmaz). Yanıt her durumda aynıdır; adres kayıtlıysa fark yalnız o adrese giden iletidedir.
 */
final class RegistrationService
{
    public function __construct(
        private readonly VerificationService $verification,
        private readonly AccountMailer $mailer,
        private readonly AccountUrls $urls,
        private readonly Timebox $timebox,
    ) {}

    public function register(string $name, string $email, #[SensitiveParameter] string $password, string $locale): void
    {
        $email = CustomerAccount::normalizeEmail($email);

        $this->timebox->call(function () use ($name, $email, $password, $locale): void {
            $hash = Hash::make($password);
            $account = CustomerAccount::findByEmail($email);
            $staff = User::query()->withTrashed()->where('email', $email)->exists();

            if ($staff || $account?->isVerified()) {
                $this->mailer->send($email, new AccountExistsMail(
                    $this->urls->mailed('login', $locale),
                    $this->urls->mailed('forgot', $locale),
                    $locale,
                ));

                return;
            }

            $account ??= new CustomerAccount(['email' => $email]);
            $account->fill(['name' => $name, 'password' => $hash, 'locale' => $locale])->save();

            $this->verification->send($account);
        }, (int) config('accounts.timebox_microseconds'));
    }
}

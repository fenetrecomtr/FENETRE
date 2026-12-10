<?php

namespace App\Services\Accounts;

use Illuminate\Support\Facades\RateLimiter;

/** Hesap formlarının hız sınırları. Anahtarlarda ham e-posta tutulmaz. */
final class AccountThrottle
{
    private const HOUR = 3600;

    /** Form gönderimi (IP başına, form başına): sınır aşıldıysa beklenecek saniye, değilse null ve deneme sayılır. */
    public function form(string $form, ?string $ip): ?int
    {
        return $this->consume("account-form:{$form}:{$ip}", (int) config('accounts.form_attempts_per_hour'), self::HOUR);
    }

    /**
     * Giriş denemesi: hesap kilidi, aynı IP'den toplam ve aynı e-posta + IP çifti için dakikalık sınır.
     * Hesap kilidi IP'den bağımsızdır: dağıtık (çok IP'li) parola tahmini tek hesapta da durdurulur.
     */
    public function login(string $email, ?string $ip): ?int
    {
        $lock = $this->lockKey($email);

        if (RateLimiter::tooManyAttempts($lock, 1)) {
            return max(1, RateLimiter::availableIn($lock));
        }

        return $this->consume("account-login-ip:{$ip}", (int) config('accounts.login.ip_attempts_per_minute'), 60)
            ?? $this->consume($this->pairKey($email, $ip), (int) config('accounts.login.attempts_per_minute'), 60);
    }

    /**
     * Hatalı girişi sayar: IP sayacı bot doğrulamasını, e-posta sayacı (IP'den bağımsız) hesap kilidini besler.
     * Eşik aşılınca hesap `account_lock_minutes` dakika kilitlenir; iletide hesabın var olup olmadığı belli edilmez.
     *
     * @return bool Bu hata hesabı yeni kilitlediyse true (çağıran, varsa hesap sahibini bilgilendirir).
     */
    public function loginFailed(string $email, ?string $ip): bool
    {
        RateLimiter::hit("account-login-failed:{$ip}", self::HOUR);

        $failures = 'account-login-failed-email:'.$this->hash($email);
        RateLimiter::hit($failures, self::HOUR);

        if (RateLimiter::tooManyAttempts($failures, max(1, (int) config('accounts.login.account_failures_per_hour')))) {
            RateLimiter::hit($this->lockKey($email), max(1, (int) config('accounts.login.account_lock_minutes')) * 60);
            RateLimiter::clear($failures);

            return true;
        }

        return false;
    }

    /**
     * Bu IP'den ya da (verildiyse) bu e-postaya yönelik yeterince hatalı deneme geldi mi? (Bot doğrulaması bundan sonra
     * istenir.) E-posta sayacı IP'den bağımsızdır: çok IP'li dağıtık tahmin tek hesapta da doğrulamayı tetikler.
     */
    public function suspicious(?string $ip, ?string $email = null): bool
    {
        $threshold = max(1, (int) config('accounts.login.captcha_after_failures'));

        return RateLimiter::tooManyAttempts("account-login-failed:{$ip}", $threshold)
            || ($email !== null && $email !== '' && RateLimiter::tooManyAttempts('account-login-failed-email:'.$this->hash($email), $threshold));
    }

    public function loginSucceeded(string $email, ?string $ip): void
    {
        RateLimiter::clear($this->pairKey($email, $ip));
        RateLimiter::clear('account-login-failed-email:'.$this->hash($email));
    }

    /** Aynı adrese gönderilecek hesap iletisi kotası; doluysa false. */
    public function allowsMail(string $email): bool
    {
        return $this->consume('account-mail:'.$this->hash($email), (int) config('accounts.mails_per_hour'), self::HOUR) === null;
    }

    private function consume(string $key, int $maxAttempts, int $decaySeconds): ?int
    {
        if (RateLimiter::tooManyAttempts($key, max(1, $maxAttempts))) {
            return max(1, RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, $decaySeconds);

        return null;
    }

    private function lockKey(string $email): string
    {
        return 'account-login-lock:'.$this->hash($email);
    }

    private function pairKey(string $email, ?string $ip): string
    {
        return 'account-login:'.$this->hash($email).'|'.$ip;
    }

    private function hash(string $email): string
    {
        return hash('sha256', mb_strtolower(trim($email)));
    }
}

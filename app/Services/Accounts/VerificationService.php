<?php

namespace App\Services\Accounts;

use App\Models\CustomerAccount;
use App\Services\Accounts\Mail\VerifyEmailMail;
use App\Support\Ops\ConfiguredUrl;
use App\Support\Security\SecurityLog;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;

/**
 * E-posta doğrulaması: süreli ve imzalı bağlantı, hesabın o anki e-posta ve parola izine bağlıdır (yeniden kayıtla parola
 * değişirse eski bağlantı geçersizdir). Doğrulama ayrıca parolayı ister: adresin sahibi, başkasının onun adresiyle açtığı
 * hesabı yanlışlıkla onaylayamaz. Doğrulanan hesap bir kez bağlanır; bağlantı yeniden oturum açtırmaz.
 */
final class VerificationService
{
    public function __construct(
        private readonly AccountUrls $urls,
        private readonly AccountMailer $mailer,
        private readonly CustomerLinker $linker,
    ) {}

    public function send(CustomerAccount $account): void
    {
        if (! $account->isVerified() && $account->password !== null) {
            $this->mailer->send($account->email, new VerifyEmailMail($account, $this->link($account)));
        }
    }

    /** Aynı yanıtla yeniden gönderim: adres kayıtlı değilse ya da zaten doğrulanmışsa hiçbir şey olmaz. */
    public function resend(string $email): void
    {
        $account = CustomerAccount::findByEmail($email);

        if ($account !== null) {
            $this->send($account);
        }
    }

    public function matches(CustomerAccount $account, mixed $fingerprint): bool
    {
        return is_string($fingerprint) && hash_equals($this->fingerprint($account), $fingerprint);
    }

    /** Bağlantıyı açan kişinin hesabın sahibi olduğunu kanıtlayan parola kontrolü (oturumsuz doğrulamada zorunlu). */
    public function passwordMatches(CustomerAccount $account, mixed $password): bool
    {
        return is_string($password) && $account->password !== null && Hash::check($password, (string) $account->password);
    }

    public function confirm(CustomerAccount $account): void
    {
        $account->forceFill(['email_verified_at' => now()])->save();
        $this->linker->link($account);

        SecurityLog::auth('customer_verified', null, ['account' => $account->public_id]);
    }

    /** İmza, sondaki eğik çizgi olmadan üretilir; doğrulama da isteği öyle okur, adres ise sitenin biçiminde yazılır. */
    private function link(CustomerAccount $account): string
    {
        $locale = $this->urls->locale($account->locale);

        $signed = ConfiguredUrl::make(fn (): string => URL::temporarySignedRoute(
            "account.verify.confirm.{$locale}",
            now()->addMinutes((int) config('accounts.verification_minutes')),
            ['account' => $account->public_id, 'h' => $this->fingerprint($account)],
        ));

        return (string) preg_replace('/\?/', '/?', $signed, 1);
    }

    private function fingerprint(CustomerAccount $account): string
    {
        return substr(hash_hmac('sha256', $account->email.'|'.$account->password, (string) config('app.key')), 0, 40);
    }
}

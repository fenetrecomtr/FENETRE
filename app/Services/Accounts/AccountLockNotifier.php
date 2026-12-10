<?php

namespace App\Services\Accounts;

use App\Models\CustomerAccount;
use App\Services\Accounts\Mail\AccountLockedMail;

/**
 * Hesap hatalı girişler nedeniyle kilitlendiğinde müşteri hesabının sahibini bilgilendirir. İleti yalnız kayıtlı adrese
 * gider; giriş ekranındaki yanıt hesabın var olup olmadığını yine ayırt ettirmez. Personel hesapları kendi bildirimini
 * (`user.account_locked`) panel giriş korumasından alır.
 */
final class AccountLockNotifier
{
    public function __construct(
        private readonly AccountMailer $mailer,
        private readonly AccountUrls $urls,
    ) {}

    public function notify(string $email): void
    {
        $account = CustomerAccount::findByEmail($email);

        if ($account === null) {
            return;
        }

        $this->mailer->send($account->email, new AccountLockedMail(
            max(1, (int) config('accounts.login.account_lock_minutes')),
            $this->urls->mailed('forgot', $account->locale),
            $account->locale,
        ));
    }
}

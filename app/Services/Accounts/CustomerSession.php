<?php

namespace App\Services\Accounts;

use App\Models\CustomerAccount;
use App\Support\Security\SecurityLog;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Müşteri oturumu (`customer` koruyucusu). Yönetim oturumundan ayrıdır ve varsayılan koruyucuyu değiştirmez.
 * Oturum parola özetine bağlıdır: parola değişince (ör. sıfırlama) diğer oturumlar düşer.
 */
final class CustomerSession
{
    private const PASSWORD_KEY = 'account.password';

    public function guard(): SessionGuard
    {
        /** @var SessionGuard */
        return Auth::guard('customer');
    }

    public function login(Request $request, CustomerAccount $account, bool $remember = false): void
    {
        $this->guard()->login($account, $remember);
        $request->session()->regenerate();
        $request->session()->put(self::PASSWORD_KEY, $this->fingerprint($account));

        $account->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();
        SecurityLog::auth('customer_login', null, ['account' => $account->public_id]);
    }

    /** Geçerli oturumun hesabı; parola sonradan değiştiyse oturum kapatılır ve null döner. */
    public function current(Request $request): ?CustomerAccount
    {
        $account = $this->guard()->user();

        if (! $account instanceof CustomerAccount) {
            return null;
        }

        $stored = $request->hasSession() ? $request->session()->get(self::PASSWORD_KEY) : null;

        if ($stored === null) {
            // "Beni hatırla" çerezinden ya da yeni kurulan oturumdan gelen kullanıcı: parola izi şimdi yazılır.
            $request->session()->put(self::PASSWORD_KEY, $this->fingerprint($account));

            return $account;
        }

        if (! hash_equals($this->fingerprint($account), (string) $stored)) {
            $this->logout($request);

            return null;
        }

        return $account;
    }

    /** Müşteri oturumunu kapatır. Aynı tarayıcıda yönetim oturumu açıksa ona dokunulmaz. */
    public function logout(Request $request): void
    {
        $account = $this->guard()->user();
        $this->guard()->logout();
        $request->session()->forget(self::PASSWORD_KEY);

        if (Auth::guard('web')->check()) {
            $request->session()->regenerate();
        } else {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($account instanceof CustomerAccount) {
            SecurityLog::auth('customer_logout', null, ['account' => $account->public_id]);
        }
    }

    private function fingerprint(CustomerAccount $account): string
    {
        return hash_hmac('sha256', (string) $account->password, (string) config('app.key'));
    }
}

<?php

namespace App\Services\Accounts;

use App\Models\CustomerAccount;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Timebox;
use SensitiveParameter;

/**
 * Tek giriş ekranı: yönetici ve müşteri aynı formu kullanır. Her denemede iki parola denetimi yapılır (hesap yoksa
 * sahte özetle) ve hatalı yanıt sabit süreli kutuda verilir; böylece bir adresin hangi tür hesaba ait olduğu, var olup
 * olmadığı ya da kilitli olduğu dışarıdan anlaşılmaz.
 */
final class SignInService
{
    public function __construct(
        private readonly AdminSignIn $admins,
        private readonly CustomerSession $customers,
        private readonly CustomerLinker $linker,
        private readonly VerificationService $verification,
        private readonly Timebox $timebox,
    ) {}

    public function attempt(Request $request, string $email, #[SensitiveParameter] string $password, bool $remember): SignInStatus
    {
        $email = CustomerAccount::normalizeEmail($email);

        return $this->timebox->call(function (Timebox $timebox) use ($request, $email, $password, $remember): SignInStatus {
            $admin = $this->admins->find($email);
            $account = CustomerAccount::findByEmail($email);
            $blocked = $admin !== null && $this->admins->isBlocked($admin, $request->ip());

            $adminPassword = $this->admins->passwordMatches($blocked ? null : $admin, $password);
            $customerPassword = $this->customerPasswordMatches($account, $password);

            if ($admin !== null && $adminPassword && $this->admins->allowed($admin, $request->ip())) {
                $timebox->returnEarly();

                return $this->signInAdministrator($request, $admin, $password, $remember);
            }

            if ($account !== null && $customerPassword) {
                $timebox->returnEarly();

                return $this->signInCustomer($request, $account, $password, $remember);
            }

            if ($admin !== null && ! $blocked) {
                // Panel girişinin dinleyicileri (deneme kaydı, kilit, uyarılar) aynı olayla çalışır.
                event(new Failed('web', $admin, ['email' => $email]));
            }

            return SignInStatus::Failed;
        }, (int) config('auth.timebox_duration', 200_000));
    }

    private function signInAdministrator(Request $request, User $admin, #[SensitiveParameter] string $password, bool $remember): SignInStatus
    {
        if ($this->customers->guard()->check()) {
            $this->customers->logout($request);
        }

        Auth::guard('web')->getProvider()->rehashPasswordIfRequired($admin, ['password' => $password]);

        if ($this->admins->challengeProvider($admin) !== null) {
            $this->admins->startChallenge($request, $admin, $remember);

            return SignInStatus::TwoFactor;
        }

        $this->admins->complete($request, $admin, $remember);

        return SignInStatus::Administrator;
    }

    private function signInCustomer(Request $request, CustomerAccount $account, #[SensitiveParameter] string $password, bool $remember): SignInStatus
    {
        $this->admins->forget($request);
        $this->customers->guard()->getProvider()->rehashPasswordIfRequired($account, ['password' => $password]);
        $this->customers->login($request, $account, $remember);

        if (! $account->isVerified()) {
            $this->verification->send($account);

            return SignInStatus::Unverified;
        }

        $this->linker->link($account);

        return SignInStatus::Customer;
    }

    private function customerPasswordMatches(?CustomerAccount $account, #[SensitiveParameter] string $password): bool
    {
        $hash = $account?->password;

        if ($hash === null) {
            Hash::check($password, DummyHash::value());

            return false;
        }

        return Hash::check($password, $hash);
    }
}

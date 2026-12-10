<?php

namespace App\Services\Accounts;

use App\Models\User;
use App\Support\Security\LoginGuard;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Contracts\MultiFactorAuthenticationProvider;
use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

/**
 * Herkese açık giriş ekranından yönetim paneline giriş. Panelin kendi girişiyle AYNI korumalar uygulanır: IP + hesap
 * engeli ve kilit (`LoginGuard`), `canAccessPanel`, Filament'in çok adımlı doğrulama sağlayıcıları ve sınırlayıcısı,
 * oturum kimliğinin yenilenmesi. Doğrulama kurulmamış ama zorunlu olan hesabı panelin ara katmanı kuruluma gönderir.
 */
final class AdminSignIn
{
    private const PENDING_KEY = 'account.two_factor';

    public function __construct(private readonly LoginGuard $guard) {}

    public function find(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    public function allowed(User $user, ?string $ip): bool
    {
        return $user->canAccessPanel($this->panel()) && ! $this->guard->isBlocked($user->email, (string) $ip);
    }

    public function isBlocked(User $user, ?string $ip): bool
    {
        return $this->guard->isBlocked($user->email, (string) $ip);
    }

    public function challengeProvider(User $user): ?MultiFactorAuthenticationProvider
    {
        Filament::setCurrentPanel($this->panel());

        return MultiFactorChallenge::make()->getFirstEnabledProvider($user);
    }

    public function complete(Request $request, User $user, bool $remember): void
    {
        $this->forget($request);
        $this->authGuard()->login($user, $remember);
        $request->session()->regenerate();
    }

    /** Parola adımı geçildi: ikinci adım beklenir. Oturum açılmaz. */
    public function startChallenge(Request $request, User $user, bool $remember): void
    {
        $request->session()->regenerate();
        $request->session()->put(self::PENDING_KEY, [
            'user' => $user->getKey(),
            'password' => $this->fingerprint($user),
            'remember' => $remember,
            'expires' => now()->addMinutes((int) config('accounts.two_factor_minutes'))->getTimestamp(),
        ]);
    }

    /**
     * Geçerli bekleyen ikinci adım. Süresi dolduysa, parola değiştiyse ya da hesap artık panele giremiyorsa silinir.
     *
     * @return array{user: User, remember: bool}|null
     */
    public function pending(Request $request): ?array
    {
        $pending = $request->session()->get(self::PENDING_KEY);

        if (! is_array($pending) || (int) $pending['expires'] < now()->getTimestamp()) {
            $this->forget($request);

            return null;
        }

        $user = User::query()->find((int) $pending['user']);

        if ($user === null || ! hash_equals($this->fingerprint($user), (string) $pending['password']) || ! $this->allowed($user, $request->ip())) {
            $this->forget($request);

            return null;
        }

        return ['user' => $user, 'remember' => (bool) $pending['remember']];
    }

    public function forget(Request $request): void
    {
        $request->session()->forget(self::PENDING_KEY);
    }

    /** Sınır aşıldıysa beklenecek saniye; değilse null ve deneme sayılır. */
    public function throttled(User $user): ?int
    {
        $challenge = MultiFactorChallenge::make();

        if ($challenge->isRateLimited($user)) {
            return max(1, $challenge->getRateLimiterAvailableInSeconds($user));
        }

        $challenge->hitRateLimiter($user);

        return null;
    }

    public function verify(User $user, #[SensitiveParameter] ?string $code, #[SensitiveParameter] ?string $recoveryCode): bool
    {
        $provider = $this->challengeProvider($user);

        if (! $provider instanceof AppAuthentication) {
            return false;
        }

        if (filled($recoveryCode)) {
            return $provider->isRecoverable() && $provider->verifyRecoveryCode(trim((string) $recoveryCode), $user);
        }

        $code = preg_replace('/\s+/', '', (string) $code);

        return filled($code) && $provider->verifyCode((string) $code, $provider->getSecret($user), shouldPreventCodeReuse: true);
    }

    /** Parola doğru mu? Hesap yoksa da aynı özet maliyeti ödenir. */
    public function passwordMatches(?User $user, #[SensitiveParameter] string $password): bool
    {
        if ($user === null) {
            Hash::check($password, DummyHash::value());

            return false;
        }

        return Hash::check($password, (string) $user->password);
    }

    public function authGuard(): StatefulGuard
    {
        /** @var StatefulGuard */
        return $this->panel()->auth();
    }

    public function panel(): Panel
    {
        return Filament::getPanel('admin');
    }

    private function fingerprint(User $user): string
    {
        return hash_hmac('sha256', (string) $user->password, (string) config('app.key'));
    }
}

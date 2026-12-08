<?php

namespace App\Filament\Pages\Auth;

use App\Support\Security\LoginGuard;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Support\Timebox;

/**
 * Giriş sayfası: Filament akışına IP + hesap engeli eklenir. Bir IP aynı hesaba pencere içinde izin verilen
 * hatalı deneme sayısını doldurduysa parola hiç denenmez ve her zamanki genel hata iletisi döner; böylece
 * saldırgan yalnızca kendi IP'sini engeller, hesabı ve sahibini dışarıda bırakamaz (bkz. `LoginGuard`).
 */
class Login extends BaseLogin
{
    public function authenticate(): ?LoginResponse
    {
        if (! $this->isSubmittingMultiFactorChallenge() && $this->isCurrentIpBlocked()) {
            // Engelli istek de normal bir hatalı giriş kadar sürer: süreden hesabın durumu anlaşılmaz.
            app(Timebox::class)->call(
                fn () => $this->throwFailureValidationException(),
                (int) config('auth.timebox_duration', 200_000),
            );
        }

        return parent::authenticate();
    }

    private function isCurrentIpBlocked(): bool
    {
        $email = $this->data['email'] ?? null;

        return is_string($email) && $email !== '' && app(LoginGuard::class)->isBlocked($email, (string) request()->ip());
    }
}

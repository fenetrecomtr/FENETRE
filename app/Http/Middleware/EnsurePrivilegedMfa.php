<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Zorunlu MFA: `config('security.mfa_required_roles')` (varsayılan Sahip ve Yönetici) rollerindeki hesaplar
 * çok adımlı doğrulamayı kurmadan hiçbir panel sayfasını açamaz; MFA kurulum ekranına yönlendirilir.
 *
 * Filament'in `isRequired` ayarı rota kaydı sırasında (oturum yokken) değerlendirilir, kullanıcıya göre
 * karar veremez; bu yüzden panel genelinde "zorunlu" işaretlenir ve kullanıcıya özel karar burada verilir.
 * Rol yükseltilen kullanıcı da aynı anda kapsama girer, çünkü karar her istekte güncel rolden alınır.
 */
class EnsurePrivilegedMfa
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Filament::auth()->user();

        if ($user instanceof User && $this->mustHaveMfa($user) && ! $user->hasMfaEnabled()) {
            return redirect()->guest(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());
        }

        return $next($request);
    }

    private function mustHaveMfa(User $user): bool
    {
        return in_array($user->role->value, (array) config('security.mfa_required_roles'), true);
    }
}

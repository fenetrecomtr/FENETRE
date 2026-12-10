<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Security\LoginGuard;
use App\Support\Security\SecurityLog;
use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Hesap sahibinin e-postadaki imzalı bağlantıyla kilidi açması. Bağlantı süreli ve imzalıdır (`signed`);
 * açmak için ayrıca onay düğmesine basılır (POST), böylece e-posta tarayıcıları bağlantıyı açıp kilidi kaldıramaz.
 * Bağlantı tek kilit olayına bağlıdır: imzalı `lock` parametresi kilit bitiş anını taşır ve hesabın şu anki kilidiyle
 * eşleşmelidir; kilit açıldıktan sonra (ya da yeni bir kilit başladığında) eski bağlantı 410 döner, tekrar kullanılamaz.
 */
class UnlockAccountController extends Controller
{
    public function show(Request $request, string $user): View
    {
        $this->resolve($user, $request);

        return view('auth.unlock', ['action' => $request->fullUrl()]);
    }

    public function confirm(Request $request, string $user, LoginGuard $guard): RedirectResponse
    {
        $account = $this->resolve($user, $request);

        $guard->clearLock($account);
        SecurityLog::auth('account_unlocked', $account, ['via' => 'email_link']);

        return redirect()->to(Filament::getPanel('admin')->getLoginUrl());
    }

    /** Kimliği ULID ile çözer; yalnızca etkin ve silinmemiş, bağlantının kilit olayı hâlâ sürüyorsa açılabilir (aksi 410). */
    private function resolve(string $publicId, Request $request): User
    {
        $account = User::query()->where('public_id', $publicId)->where('is_active', true)->firstOrFail();

        abort_unless($account->isLocked() && (int) $request->query('lock') === $account->locked_until->getTimestamp(), 410);

        return $account;
    }
}

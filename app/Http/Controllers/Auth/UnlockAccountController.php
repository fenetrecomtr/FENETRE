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
 */
class UnlockAccountController extends Controller
{
    public function show(Request $request, string $user): View
    {
        $this->resolve($user);

        return view('auth.unlock', ['action' => $request->fullUrl()]);
    }

    public function confirm(string $user, LoginGuard $guard): RedirectResponse
    {
        $account = $this->resolve($user);

        $guard->clearLock($account);
        SecurityLog::auth('account_unlocked', $account, ['via' => 'email_link']);

        return redirect()->to(Filament::getPanel('admin')->getLoginUrl());
    }

    /** Kimliği ULID ile çözer; yalnızca etkin ve silinmemiş hesap açılabilir. */
    private function resolve(string $publicId): User
    {
        return User::query()->where('public_id', $publicId)->where('is_active', true)->firstOrFail();
    }
}

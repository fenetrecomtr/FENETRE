<?php

namespace App\Services\Accounts;

use App\Support\Panel\PanelPath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Oturumu zaten açık ziyaretçinin giriş/kayıt ekranından gideceği yer. */
final class SignedInRedirect
{
    public function __construct(
        private readonly CustomerSession $customers,
        private readonly AdminSignIn $admins,
        private readonly AccountUrls $urls,
        private readonly CustomerAreaUrls $area,
    ) {}

    public function for(Request $request): ?RedirectResponse
    {
        $account = $this->customers->current($request);

        if ($account !== null) {
            return redirect()->away($account->isVerified() ? $this->area->url('home', $account->locale) : $this->urls->url('verify'));
        }

        $user = Auth::guard('web')->user();

        return $user !== null && $user->canAccessPanel($this->admins->panel()) ? redirect()->away(PanelPath::url()) : null;
    }
}

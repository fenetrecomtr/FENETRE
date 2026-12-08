<?php

namespace App\Http\Controllers\Accounts;

use App\Services\Accounts\AccountUrls;
use App\Services\Accounts\AdminSignIn;
use App\Services\Accounts\CustomerSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Müşteri oturumunu kapatır; tarayıcıdan bu kökenin önbelleğini ve depolamasını silmesini ister. */
final class LogoutController
{
    public function __construct(
        private readonly CustomerSession $customers,
        private readonly AdminSignIn $admins,
        private readonly AccountUrls $urls,
    ) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $this->admins->forget($request);
        $this->customers->logout($request);

        return redirect()->away($this->urls->url('login'))
            ->with('status', __('accounts.logout.done'))
            ->withHeaders(['Clear-Site-Data' => '"cache", "storage"']);
    }
}

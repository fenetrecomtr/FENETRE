<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Requests\Accounts\TwoFactorRequest;
use App\Http\Responses\AccountPageRenderer;
use App\Services\Accounts\AccountUrls;
use App\Services\Accounts\AdminSignIn;
use App\Services\Accounts\IntendedDestination;
use App\Support\Panel\PanelPath;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Yönetici girişinin ikinci adımı (kimlik doğrulama uygulaması ya da kurtarma kodu). Parola adımı olmadan açılmaz. */
final class TwoFactorController
{
    public function __construct(
        private readonly AccountPageRenderer $pages,
        private readonly AdminSignIn $admins,
        private readonly AccountUrls $urls,
        private readonly IntendedDestination $intended,
    ) {}

    public function show(Request $request): Response
    {
        $pending = $this->admins->pending($request);

        if ($pending === null) {
            return redirect()->away($this->urls->url('login'));
        }

        $provider = $this->admins->challengeProvider($pending['user']);

        // Bu ekranın çizmediği bir sağlayıcı etkinse ikinci adım panelin kendi girişinde tamamlanır.
        if (! $provider instanceof AppAuthentication) {
            $this->admins->forget($request);

            return redirect()->away(PanelPath::loginUrl());
        }

        return $this->pages->render($request, 'two-factor', 'accounts.two-factor', __('accounts.two_factor.title'), [
            'recoverable' => $provider->isRecoverable(),
        ], languagePage: 'two-factor');
    }

    public function store(TwoFactorRequest $request): RedirectResponse
    {
        $pending = $this->admins->pending($request);

        if ($pending === null) {
            return redirect()->away($this->urls->url('login'))->withErrors(['email' => __('accounts.two_factor.expired')]);
        }

        $field = filled($request->validated('recovery_code')) ? 'recovery_code' : 'code';
        $wait = $this->admins->throttled($pending['user']);

        if ($wait !== null) {
            return $this->back($field, trans_choice('accounts.errors.throttled', $wait, ['seconds' => $wait]));
        }

        if (! $this->admins->verify($pending['user'], $request->validated('code'), $request->validated('recovery_code'))) {
            return $this->back($field, __('accounts.two_factor.invalid'));
        }

        $this->admins->complete($request, $pending['user'], $pending['remember']);

        return redirect()->away($this->intended->forAdministrator($request));
    }

    private function back(string $field, string $message): RedirectResponse
    {
        return redirect()->away($this->urls->url('two-factor'))->withErrors([$field => $message]);
    }
}

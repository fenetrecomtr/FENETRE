<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Requests\Accounts\SignInRequest;
use App\Http\Responses\AccountPageRenderer;
use App\Services\Accounts\AccountCaptcha;
use App\Services\Accounts\AccountLockNotifier;
use App\Services\Accounts\AccountThrottle;
use App\Services\Accounts\AccountUrls;
use App\Services\Accounts\IntendedDestination;
use App\Services\Accounts\SignedInRedirect;
use App\Services\Accounts\SignInService;
use App\Services\Accounts\SignInStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Giriş ekranı: yöneticiler ve müşteriler aynı formu kullanır. */
final class LoginController
{
    public function __construct(
        private readonly AccountPageRenderer $pages,
        private readonly SignInService $signIn,
        private readonly AccountThrottle $throttle,
        private readonly AccountCaptcha $captcha,
        private readonly AccountLockNotifier $lockNotice,
        private readonly AccountUrls $urls,
        private readonly IntendedDestination $intended,
        private readonly SignedInRedirect $signedIn,
    ) {}

    public function show(Request $request): Response
    {
        return $this->signedIn->for($request) ?? $this->pages->render($request, 'login', 'accounts.login', __('accounts.login.title'), [
            'captcha' => $this->captcha->forLogin($request),
        ]);
    }

    public function store(SignInRequest $request): RedirectResponse
    {
        $email = (string) $request->validated('email');

        if ($request->isBot()) {
            return $this->back($request, __('accounts.login.failed'));
        }

        $wait = $this->throttle->login($email, $request->ip());

        if ($wait !== null) {
            return $this->back($request, trans_choice('accounts.errors.throttled', $wait, ['seconds' => $wait]));
        }

        if (! $this->captcha->passesLogin($request)) {
            return $this->back($request, __('accounts.errors.verification_failed'));
        }

        $status = $this->signIn->attempt($request, $email, (string) $request->validated('password'), $request->boolean('remember'));

        if ($status === SignInStatus::Failed) {
            if ($this->throttle->loginFailed($email, $request->ip())) {
                $this->lockNotice->notify($email);
            }

            return $this->back($request, __('accounts.login.failed'));
        }

        $this->throttle->loginSucceeded($email, $request->ip());

        return match ($status) {
            SignInStatus::Administrator => redirect()->away($this->intended->forAdministrator($request)),
            SignInStatus::TwoFactor => redirect()->away($this->urls->url('two-factor')),
            SignInStatus::Unverified => redirect()->away($this->urls->url('verify')),
            default => redirect()->away($this->intended->forCustomer($request)),
        };
    }

    private function back(SignInRequest $request, string $message): RedirectResponse
    {
        return redirect()->away($this->urls->url('login'))
            ->withInput($request->only('email', 'remember'))
            ->withErrors(['email' => $message]);
    }
}

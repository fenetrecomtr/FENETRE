<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Requests\Accounts\RegisterRequest;
use App\Http\Responses\AccountPageRenderer;
use App\Services\Accounts\AccountCaptcha;
use App\Services\Accounts\AccountThrottle;
use App\Services\Accounts\AccountUrls;
use App\Services\Accounts\RegistrationService;
use App\Services\Accounts\SignedInRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Kayıt ekranı. Yalnız müşteri hesabı açar; yanıt adres kayıtlı olsun olmasın aynıdır. */
final class RegisterController
{
    public function __construct(
        private readonly AccountPageRenderer $pages,
        private readonly RegistrationService $registration,
        private readonly AccountThrottle $throttle,
        private readonly AccountCaptcha $captcha,
        private readonly AccountUrls $urls,
        private readonly SignedInRedirect $signedIn,
    ) {}

    public function show(Request $request): Response
    {
        return $this->signedIn->for($request) ?? $this->pages->render($request, 'register', 'accounts.register', __('accounts.register.title'), [
            'captcha' => $this->captcha->forForm(),
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $done = redirect()->away($this->urls->url('verify'))->with('status', __('accounts.verify.requested'));

        if ($request->isBot()) {
            return $done;
        }

        $wait = $this->throttle->form('register', $request->ip());

        if ($wait !== null) {
            return $this->back($request, trans_choice('accounts.errors.throttled', $wait, ['seconds' => $wait]));
        }

        if (! $this->captcha->passes($request)) {
            return $this->back($request, __('accounts.errors.verification_failed'));
        }

        $data = $request->validated();
        $this->registration->register((string) $data['name'], (string) $data['email'], (string) $data['password'], $this->urls->locale());

        return $done;
    }

    private function back(RegisterRequest $request, string $message): RedirectResponse
    {
        return redirect()->away($this->urls->url('register'))
            ->withInput($request->only('name', 'email'))
            ->withErrors(['email' => $message]);
    }
}

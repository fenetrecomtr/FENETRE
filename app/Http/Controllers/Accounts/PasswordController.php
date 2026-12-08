<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Requests\Accounts\EmailRequest;
use App\Http\Requests\Accounts\ResetPasswordRequest;
use App\Http\Responses\AccountPageRenderer;
use App\Services\Accounts\AccountCaptcha;
use App\Services\Accounts\AccountThrottle;
use App\Services\Accounts\AccountUrls;
use App\Services\Accounts\CustomerSession;
use App\Services\Accounts\PasswordRecoveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** "Parolamı unuttum" ve yeni parola ekranları. İstek yanıtı her adres için aynıdır. */
final class PasswordController
{
    public function __construct(
        private readonly AccountPageRenderer $pages,
        private readonly PasswordRecoveryService $recovery,
        private readonly AccountThrottle $throttle,
        private readonly AccountCaptcha $captcha,
        private readonly AccountUrls $urls,
        private readonly CustomerSession $customers,
    ) {}

    public function request(Request $request): Response
    {
        return $this->pages->render($request, 'forgot', 'accounts.forgot', __('accounts.forgot.title'), [
            'captcha' => $this->captcha->forForm(),
        ]);
    }

    public function send(EmailRequest $request): RedirectResponse
    {
        $done = redirect()->away($this->urls->url('forgot'))->with('status', __('accounts.forgot.sent'));

        if ($request->isBot()) {
            return $done;
        }

        $wait = $this->throttle->form('forgot', $request->ip());

        if ($wait !== null) {
            return $this->refused($request, trans_choice('accounts.errors.throttled', $wait, ['seconds' => $wait]));
        }

        if (! $this->captcha->passes($request)) {
            return $this->refused($request, __('accounts.errors.verification_failed'));
        }

        $this->recovery->request((string) $request->validated('email'), $this->urls->locale());

        return $done;
    }

    public function edit(Request $request, string $token): Response
    {
        $email = $request->query('email');

        if (! is_string($email) || ! $this->recovery->isValid($email, $token)) {
            return $this->pages->render($request, 'reset', 'accounts.link-invalid', __('accounts.reset.invalid_title'), [
                'message' => __('accounts.reset.invalid'),
                'actionLabel' => __('accounts.reset.request_new'),
                'actionUrl' => $this->urls->url('forgot'),
            ], 410, 'forgot');
        }

        return $this->pages->render($request, 'reset', 'accounts.reset', __('accounts.reset.title'), [
            'action' => $this->urls->url('reset', null, $token, ['email' => $email]),
            'email' => $email,
        ], languagePage: 'forgot');
    }

    public function update(ResetPasswordRequest $request, string $token): RedirectResponse
    {
        $email = (string) $request->validated('email');
        $back = redirect()->away($this->urls->url('reset', null, $token, ['email' => $email]));
        $wait = $this->throttle->form('reset', $request->ip());

        if ($wait !== null) {
            return $back->withErrors(['email' => trans_choice('accounts.errors.throttled', $wait, ['seconds' => $wait])]);
        }

        if (! $this->recovery->reset($email, $token, (string) $request->validated('password'))) {
            return $back->withErrors(['email' => __('accounts.reset.invalid')]);
        }

        if ($this->customers->guard()->check()) {
            $this->customers->logout($request);
        }

        return redirect()->away($this->urls->url('login'))->with('status', __('accounts.reset.done'));
    }

    private function refused(EmailRequest $request, string $message): RedirectResponse
    {
        return redirect()->away($this->urls->url('forgot'))->withInput($request->only('email'))->withErrors(['email' => $message]);
    }
}

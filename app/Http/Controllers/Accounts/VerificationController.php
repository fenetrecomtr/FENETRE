<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Requests\Accounts\EmailRequest;
use App\Http\Requests\Accounts\VerifyEmailRequest;
use App\Http\Responses\AccountPageRenderer;
use App\Models\CustomerAccount;
use App\Services\Accounts\AccountCaptcha;
use App\Services\Accounts\AccountThrottle;
use App\Services\Accounts\AccountUrls;
use App\Services\Accounts\CustomerAreaUrls;
use App\Services\Accounts\CustomerSession;
use App\Services\Accounts\IntendedDestination;
use App\Services\Accounts\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * E-posta doğrulaması: bekleme ekranı (yeniden gönderme) ve imzalı bağlantının onayı. Bağlantı iki adımlıdır (GET onay
 * sayfası, POST doğrular), böylece e-posta tarayıcılarının ön yüklemesi hesabı doğrulayamaz.
 */
final class VerificationController
{
    public function __construct(
        private readonly AccountPageRenderer $pages,
        private readonly VerificationService $verification,
        private readonly AccountThrottle $throttle,
        private readonly AccountCaptcha $captcha,
        private readonly AccountUrls $urls,
        private readonly CustomerSession $customers,
        private readonly IntendedDestination $intended,
        private readonly CustomerAreaUrls $area,
    ) {}

    public function notice(Request $request): Response
    {
        $account = $this->customers->current($request);

        if ($account?->isVerified()) {
            return redirect()->away($this->area->url('home', $account->locale));
        }

        return $this->pages->render($request, 'verify', 'accounts.verify', __('accounts.verify.title'), [
            'account' => $account,
            'captcha' => $this->captcha->forForm(),
        ]);
    }

    public function resend(Request $request): RedirectResponse
    {
        $account = $this->customers->current($request);
        $done = redirect()->away($this->urls->url('verify'))->with('status', __('accounts.verify.requested'));
        $form = $account === null ? app(EmailRequest::class) : null;

        if ($form?->isBot()) {
            return $done;
        }

        $wait = $this->throttle->form('verify', $request->ip());

        if ($wait !== null) {
            return $done->with('status', null)->withErrors(['email' => trans_choice('accounts.errors.throttled', $wait, ['seconds' => $wait])]);
        }

        if ($account !== null) {
            $this->verification->send($account);

            return $done;
        }

        if (! $this->captcha->passes($request)) {
            return redirect()->away($this->urls->url('verify'))->withErrors(['email' => __('accounts.errors.verification_failed')]);
        }

        $this->verification->resend((string) $form?->validated('email'));

        return $done;
    }

    public function confirm(Request $request, string $account): Response
    {
        $record = $this->linked($request, $account);

        if ($record === null) {
            return $this->invalid($request);
        }

        if ($record->isVerified()) {
            return $this->alreadyVerified();
        }

        return $this->pages->render($request, 'verify', 'accounts.verify-confirm', __('accounts.verify.confirm_title'), [
            'action' => $request->getRequestUri(),
            'email' => $record->email,
            'needsPassword' => $this->customers->current($request)?->id !== $record->id,
        ]);
    }

    public function verify(VerifyEmailRequest $request, string $account): Response
    {
        $record = $this->linked($request, $account);

        if ($record === null) {
            return $this->invalid($request);
        }

        if ($record->isVerified()) {
            return $this->alreadyVerified();
        }

        $signedIn = $this->customers->current($request)?->id === $record->id;

        if (! $signedIn) {
            $wait = $this->throttle->form('confirm', $request->ip());
            $error = match (true) {
                $wait !== null => trans_choice('accounts.errors.throttled', $wait, ['seconds' => $wait]),
                ! Hash::check((string) $request->validated('password'), (string) $record->password) => __('accounts.verify.wrong_password'),
                default => null,
            };

            if ($error !== null) {
                return redirect()->to($request->fullUrl())->withErrors(['password' => $error]);
            }
        }

        $this->verification->confirm($record);

        if (! $signedIn) {
            $this->customers->login($request, $record);
        }

        return redirect()->away($this->intended->forCustomer($request))->with('notice', __('accounts.verify.done'));
    }

    /** İmzası geçerli ve hesabın bugünkü e-posta/parola izine uyan bağlantının hesabı. */
    private function linked(Request $request, string $publicId): ?CustomerAccount
    {
        if (! URL::hasValidSignature($request)) {
            return null;
        }

        $account = CustomerAccount::query()->where('public_id', $publicId)->first();

        return $account !== null && $this->verification->matches($account, $request->query('h')) ? $account : null;
    }

    private function invalid(Request $request): Response
    {
        return $this->pages->render($request, 'verify', 'accounts.link-invalid', __('accounts.verify.invalid_title'), [
            'message' => __('accounts.verify.invalid'),
            'actionLabel' => __('accounts.verify.request_new'),
            'actionUrl' => $this->urls->url('verify'),
        ], 403);
    }

    private function alreadyVerified(): RedirectResponse
    {
        return redirect()->away($this->urls->url('login'))->with('status', __('accounts.verify.already'));
    }
}

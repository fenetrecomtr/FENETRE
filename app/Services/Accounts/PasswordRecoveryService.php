<?php

namespace App\Services\Accounts;

use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\User;
use App\Services\Accounts\Mail\PasswordLinkMail;
use App\Support\Ops\ConfiguredUrl;
use App\Support\Security\SecurityLog;
use Filament\Auth\Notifications\ResetPassword as PanelResetPassword;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use SensitiveParameter;

/**
 * Parola belirleme ve sıfırlama. İstek her adrese aynı yanıtı verir. Personel adresine panelin kendi sıfırlama bildirimi,
 * müşteri hesabına tek kullanımlık, özetli saklanan ve süreli bağlantı gider. Hesabı olmayan mevcut müşteri için
 * parolasız, doğrulanmamış bir hesap açılır; parolayı belirlemek adresin sahipliğini kanıtlar ve kayıt o anda bağlanır.
 */
final class PasswordRecoveryService
{
    private const BROKER = 'customers';

    public function __construct(
        private readonly AccountUrls $urls,
        private readonly AccountMailer $mailer,
        private readonly AdminSignIn $admins,
        private readonly CustomerLinker $linker,
        private readonly Timebox $timebox,
    ) {}

    public function request(string $email, string $locale): void
    {
        $email = CustomerAccount::normalizeEmail($email);

        $this->timebox->call(function () use ($email, $locale): void {
            $staff = $this->admins->find($email);

            if ($staff !== null && $staff->canAccessPanel($this->admins->panel())) {
                $this->sendStaffLink($email);
            }

            $account = CustomerAccount::findByEmail($email) ?? ($staff === null ? $this->shellFor($email, $locale) : null);

            if ($account !== null) {
                $this->sendCustomerLink($account);
            }
        }, (int) config('accounts.timebox_microseconds'));
    }

    public function isValid(string $email, #[SensitiveParameter] string $token): bool
    {
        $account = CustomerAccount::findByEmail($email);

        return $account !== null && $this->broker()->tokenExists($account, $token);
    }

    /** Jeton geçerliyse parolayı yazar, adresi doğrulanmış sayar ve kaydı bağlar; jeton tüketilir. */
    public function reset(string $email, #[SensitiveParameter] string $token, #[SensitiveParameter] string $password): bool
    {
        $status = $this->broker()->reset(
            ['email' => CustomerAccount::normalizeEmail($email), 'token' => $token, 'password' => $password, 'password_confirmation' => $password],
            function (CustomerAccount $account, string $password): void {
                $account->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    'email_verified_at' => $account->email_verified_at ?? now(),
                ])->save();

                $this->linker->link($account);
                SecurityLog::auth('customer_password_reset', null, ['account' => $account->public_id]);
            },
        );

        return $status === Password::PASSWORD_RESET;
    }

    private function sendCustomerLink(CustomerAccount $account): void
    {
        $this->broker()->sendResetLink(['email' => $account->email], function (CustomerAccount $account, string $token): void {
            $locale = $this->urls->locale($account->locale);
            $url = $this->urls->mailed('reset', $locale, $token, ['email' => $account->email]);

            $this->mailer->send($account->email, new PasswordLinkMail($account, $url));
        });
    }

    private function sendStaffLink(string $email): void
    {
        $panel = $this->admins->panel();

        Password::broker($panel->getAuthPasswordBroker())->sendResetLink(['email' => $email], function (User $user, string $token) use ($panel): void {
            $notification = app(PanelResetPassword::class, ['token' => $token]);
            $notification->url = ConfiguredUrl::make(fn (): string => $panel->getResetPasswordUrl($token, $user));

            $user->notify($notification);
        });
    }

    private function shellFor(string $email, string $locale): ?CustomerAccount
    {
        // Sütun harf duyarsız karşılaştırılır (`utf8mb4_unicode_ci`); `LOWER()` sarmalayıcısı e-posta indeksini devre dışı bırakırdı.
        $customer = Customer::query()->where('email', $email)->orderBy('id')->first();

        if ($customer === null) {
            return null;
        }

        return CustomerAccount::query()->createOrFirst(['email' => $email], [
            'name' => $customer->name,
            'locale' => $this->urls->locale($customer->locale ?: $locale),
        ]);
    }

    private function broker(): PasswordBroker
    {
        /** @var PasswordBroker */
        return Password::broker(self::BROKER);
    }
}

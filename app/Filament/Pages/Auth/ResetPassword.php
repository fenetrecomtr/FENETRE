<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Http\Responses\Contracts\PasswordResetResponse;
use Filament\Auth\Pages\PasswordReset\ResetPassword as BaseResetPassword;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Password;

/**
 * Parola belirleme sayfası. Hem "parolamı unuttum" (kısa ömürlü `users` broker'ı) hem davet (uzun ömürlü
 * `invitations` broker'ı) bağlantılarını karşılar; belirtecin hangi broker'a ait olduğu, geçerli olduğu
 * broker'dan anlaşılır. Her belirteç yalnızca kendi broker'ının süresiyle doğrulanır.
 */
class ResetPassword extends BaseResetPassword
{
    private const INVITATION_BROKER = 'invitations';

    public function resetPassword(): ?PasswordResetResponse
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $previous = $panel->getAuthPasswordBroker();

        $panel->authPasswordBroker($this->isInvitationToken() ? self::INVITATION_BROKER : $previous);

        try {
            return parent::resetPassword();
        } finally {
            $panel->authPasswordBroker($previous);
        }
    }

    /** Belirteç, davet tablosunda bu e-posta için geçerli (süresi dolmamış) bir kayıtla eşleşiyor mu? */
    private function isInvitationToken(): bool
    {
        if (blank($this->email) || blank($this->token)) {
            return false;
        }

        $broker = Password::broker(self::INVITATION_BROKER);
        $user = $broker->getUser(['email' => $this->email]);

        return $user !== null && $broker->tokenExists($user, $this->token);
    }
}

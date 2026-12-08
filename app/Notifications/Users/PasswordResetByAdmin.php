<?php

namespace App\Notifications\Users;

use App\Enums\Comms\NotificationEvent;
use App\Notifications\Comms\CatalogNotification;
use Filament\Facades\Filament;

/**
 * Yöneticinin başlattığı parola sıfırlama: yeni parolayı kullanıcı kendisi belirler; parola kimseye gösterilmez.
 * İçerik `user.password_reset_by_admin` kataloğundan gelir; belirteç gönderim günlüğüne yazılmaz ve e-posta
 * kuyruğa girmeden, eşzamanlı gönderilir.
 */
class PasswordResetByAdmin extends CatalogNotification
{
    public function __construct(private readonly string $token)
    {
        parent::__construct(NotificationEvent::UserPasswordResetByAdmin);
    }

    /** @return array<string, mixed> */
    public function variables(object $notifiable): array
    {
        return [
            'expires_minutes' => (int) config('auth.passwords.users.expire'),
            'action_url' => Filament::getPanel('admin')->getResetPasswordUrl($this->token, $notifiable),
        ];
    }
}

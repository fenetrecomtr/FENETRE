<?php

namespace App\Notifications\Users;

use App\Enums\Comms\NotificationEvent;
use App\Notifications\Comms\CatalogNotification;
use App\Support\Ops\ConfiguredUrl;
use App\Support\Panel\PanelPath;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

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
        if (! $notifiable instanceof Model) {
            throw new InvalidArgumentException('Parola sıfırlama bağlantısı yalnızca kullanıcı kaydı için üretilir.');
        }

        return [
            'expires_minutes' => (int) config('auth.passwords.users.expire'),
            'action_url' => ConfiguredUrl::make(fn (): string => Filament::getPanel(PanelPath::PANEL_ID)->getResetPasswordUrl($this->token, $notifiable)),
        ];
    }
}

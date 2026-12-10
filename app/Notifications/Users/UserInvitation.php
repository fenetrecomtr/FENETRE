<?php

namespace App\Notifications\Users;

use App\Enums\Comms\NotificationEvent;
use App\Models\User;
use App\Notifications\Comms\CatalogNotification;
use App\Support\Ops\ConfiguredUrl;
use App\Support\Panel\PanelPath;
use Filament\Facades\Filament;

/**
 * Davet e-postası: parola içermez, yalnızca imzalı "parola belirle" bağlantısı taşır.
 * Bağlantı Filament'in parola sıfırlama sayfasını kullanır; süreli ve tek kullanımlıktır.
 * İçerik `user.invited` kataloğundan gelir; bağlantı tek kullanımlık olduğu için gönderim günlüğüne yazılmaz ve
 * e-posta kuyruğa girmeden, eşzamanlı gönderilir.
 */
class UserInvitation extends CatalogNotification
{
    public function __construct(private readonly string $token)
    {
        parent::__construct(NotificationEvent::UserInvited);
    }

    /** @return array<string, mixed> */
    public function variables(object $notifiable): array
    {
        /** @var User $notifiable */
        return [
            'role' => $notifiable->role->label(),
            'expires_hours' => intdiv((int) config('auth.passwords.invitations.expire'), 60),
            'action_url' => ConfiguredUrl::make(fn (): string => Filament::getPanel(PanelPath::PANEL_ID)->getResetPasswordUrl($this->token, $notifiable)),
        ];
    }
}

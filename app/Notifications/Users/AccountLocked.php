<?php

namespace App\Notifications\Users;

use App\Enums\Comms\NotificationEvent;
use App\Models\User;
use App\Notifications\Comms\CatalogNotification;
use App\Support\Ops\ConfiguredUrl;
use Illuminate\Support\Facades\URL;

/**
 * Hesap hatalı girişler nedeniyle kilitlendiğinde hesap sahibine giden e-posta (`user.account_locked`). İçindeki imzalı
 * bağlantı, kilit süresinin dolmasını beklemeden kilidi açar; bağlantıyı yalnızca e-posta kutusunun sahibi görebilir.
 * Bağlantı gönderim günlüğüne yazılmaz ve e-posta kuyruğa girmeden eşzamanlı gönderilir.
 */
class AccountLocked extends CatalogNotification
{
    public function __construct()
    {
        parent::__construct(NotificationEvent::UserAccountLocked);
    }

    /** @return array<string, mixed> */
    public function variables(object $notifiable): array
    {
        /** @var User $notifiable */
        $minutes = (int) config('security.lockout.unlock_link_minutes');

        return [
            'unlock_minutes' => $minutes,
            'action_url' => ConfiguredUrl::make(fn (): string => URL::temporarySignedRoute('security.unlock', now()->addMinutes($minutes), ['user' => $notifiable->public_id, 'lock' => $notifiable->locked_until?->getTimestamp() ?? 0])),
        ];
    }
}

<?php

namespace App\Notifications\Users;

use App\Enums\Comms\NotificationEvent;
use App\Notifications\Comms\CatalogNotification;

/**
 * Yönetici veya Sahip hesabına çok sayıda hatalı giriş denendiğinde Sahip'lere giden uyarı (`user.login_alert`):
 * panel içi bildirim + e-posta. Ham e-posta içermez; hedef hesabın adı yeterlidir.
 */
class LoginAlert extends CatalogNotification
{
    public function __construct(string $targetName)
    {
        parent::__construct(NotificationEvent::UserLoginAlert, ['target_name' => $targetName]);
    }
}

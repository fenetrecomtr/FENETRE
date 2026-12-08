<?php

namespace App\Notifications\Users;

use App\Enums\Comms\NotificationEvent;
use App\Notifications\Comms\CatalogNotification;

/**
 * Hesabın e-posta adresi değiştirildiğinde ESKİ adrese giden bildirim (`user.email_changed`). Hesap devralma girişimini
 * eski adresin sahibi fark edebilsin diye gönderilir; yeni adres iletide yer almaz.
 */
class EmailChanged extends CatalogNotification
{
    public function __construct()
    {
        parent::__construct(NotificationEvent::UserEmailChanged);
    }
}

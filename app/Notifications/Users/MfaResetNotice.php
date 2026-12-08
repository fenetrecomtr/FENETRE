<?php

namespace App\Notifications\Users;

use App\Enums\Comms\NotificationEvent;
use App\Notifications\Comms\CatalogNotification;

/** Hesabın çok adımlı doğrulaması sıfırlandığında hesap sahibine giden bilgilendirme (`user.mfa_reset`). */
class MfaResetNotice extends CatalogNotification
{
    public function __construct()
    {
        parent::__construct(NotificationEvent::UserMfaReset);
    }
}

<?php

namespace App\Notifications\Users;

use App\Enums\Comms\NotificationEvent;
use App\Notifications\Comms\CatalogNotification;

/** Daha önce görülmemiş IP/tarayıcı ile girişte hesap sahibine giden bilgilendirme (`user.login_new_device`). */
class NewDeviceLogin extends CatalogNotification
{
    public function __construct(string $ip, string $userAgent)
    {
        parent::__construct(NotificationEvent::UserLoginNewDevice, ['ip' => $ip, 'agent' => $userAgent]);
    }
}

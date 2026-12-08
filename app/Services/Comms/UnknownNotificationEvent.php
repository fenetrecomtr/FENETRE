<?php

namespace App\Services\Comms;

use InvalidArgumentException;

/** Katalogda (`NotificationEvent`) olmayan bir olay anahtarı gönderilmeye çalışıldı: programlama hatasıdır, yutulmaz. */
class UnknownNotificationEvent extends InvalidArgumentException
{
    public static function forKey(string $key): self
    {
        return new self("Bildirim kataloğunda olmayan olay: {$key}");
    }
}

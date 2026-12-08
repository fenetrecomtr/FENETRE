<?php

namespace App\Enums\Comms;

/** Bildirim ciddiyeti; `Critical` kullanıcı tercihlerini aşar ve hız sınırlamasına/fırtına bastırmasına takılmaz. */
enum NotificationSeverity: string
{
    case Info = 'info';
    case Notice = 'notice';
    case Warning = 'warning';
    case Critical = 'critical';

    /** Kuyruk adı: kritik mesajlar diğer trafiğin arkasında beklemez. */
    public function queueName(): string
    {
        return $this === self::Critical
            ? (string) config('comms.queues.critical')
            : (string) config('comms.queues.messages');
    }

    public function label(): string
    {
        return __('comms.severities.'.$this->value);
    }
}

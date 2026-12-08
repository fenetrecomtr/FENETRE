<?php

namespace App\Notifications\Comms\Channels;

use App\Enums\Comms\MessageChannel;
use App\Notifications\Comms\CatalogNotification;
use App\Services\Comms\MessageSender;

/** Katalog bildirimini SMS olarak gönderim günlüğüne yazar ve gönderimi başlatır. */
class OutboundSmsChannel
{
    public function __construct(private readonly MessageSender $sender) {}

    public function send(object $notifiable, CatalogNotification $notification): void
    {
        $notification->collect($this->sender->send(
            $notification->recipientFor($notifiable),
            $notification->event,
            MessageChannel::Sms,
            $notification->dataFor($notifiable),
            $notification->subject,
            $notification->dedupe,
            $notification->triggeredBy,
        ));
    }
}

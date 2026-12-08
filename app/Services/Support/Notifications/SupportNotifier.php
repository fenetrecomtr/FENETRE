<?php

namespace App\Services\Support\Notifications;

use App\Enums\Support\SupportNotificationEvent;
use App\Models\Support\Ticket;

/**
 * Destek servislerinin bildirim çıkışı. Kanal, tercih ve şablon mantığı iletişim altyapısındadır
 * (`NotificationDispatcher`); bu arayüzün gerçek uygulaması entegrasyon adımında o altyapıya bağlanır.
 * Servisler bildirim göndermek için YALNIZ bu arayüzü çağırır.
 */
interface SupportNotifier
{
    /**
     * @param  array<string, mixed>  $context  Olaya özgü ek bilgi (ör. `assignee_id`, `message_id`); kişisel veri içermez.
     */
    public function notify(SupportNotificationEvent $event, Ticket $ticket, array $context = []): void;
}

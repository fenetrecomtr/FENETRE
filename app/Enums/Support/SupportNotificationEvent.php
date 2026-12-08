<?php

namespace App\Enums\Support;

/**
 * Destek alanının bildirim olayları. Bildirim gönderimi (kanal, tercih, şablon) iletişim altyapısındadır;
 * destek servisleri yalnız bu sabitlerle `SupportNotifier` arayüzünü çağırır. Değerler iletişim
 * kataloğundaki olay anahtarlarıyla eşlenir (entegrasyon: `SupportNotifier` uygulaması).
 */
enum SupportNotificationEvent: string
{
    case TicketAssigned = 'support.ticket_assigned';
    case NewTicketInQueue = 'support.new_ticket_in_queue';
    case CustomerReplied = 'support.customer_replied';
    case SlaWarning = 'support.sla_warning';
    case SlaBreached = 'support.sla_breached';
    case TicketEscalated = 'support.ticket_escalated';
    case TicketOpenedAcknowledgement = 'support.ticket_acknowledged';
    case AgentReplied = 'support.agent_replied';
    case TicketResolved = 'support.ticket_resolved';
    case PendingReminder = 'support.pending_reminder';
}

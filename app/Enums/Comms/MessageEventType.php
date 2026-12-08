<?php

namespace App\Enums\Comms;

/** `comms_message_events` satır türleri; her biri mesajın yaşamındaki tek bir olaydır. */
enum MessageEventType: string
{
    case Queued = 'queued';
    case Sending = 'sending';
    case Sent = 'sent';
    case Deferred = 'deferred';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case BouncedSoft = 'bounced_soft';
    case BouncedHard = 'bounced_hard';
    case Complained = 'complained';
    case Suppressed = 'suppressed';
    case RetryScheduled = 'retry_scheduled';
    case WebhookReceived = 'webhook_received';

    /** Olayın mesaj durumuna yansıması; durumu değiştirmeyen olaylar için null. */
    public function resultingStatus(): ?MessageStatus
    {
        return match ($this) {
            self::Queued, self::RetryScheduled => MessageStatus::Queued,
            self::Sending => MessageStatus::Sending,
            self::Sent => MessageStatus::Sent,
            self::Delivered => MessageStatus::Delivered,
            self::Failed => MessageStatus::Failed,
            self::BouncedHard => MessageStatus::Bounced,
            self::Complained => MessageStatus::Complained,
            self::Suppressed => MessageStatus::Suppressed,
            self::Deferred, self::BouncedSoft, self::WebhookReceived => null,
        };
    }

    public function label(): string
    {
        return __('comms.event_types.'.$this->value);
    }
}

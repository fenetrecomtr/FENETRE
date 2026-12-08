<?php

namespace App\Enums\Comms;

/** Giden mesajın durum projeksiyonu; gerçek zaman çizelgesi `comms_message_events` tablosundadır. */
enum MessageStatus: string
{
    case Queued = 'queued';
    case Sending = 'sending';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Bounced = 'bounced';
    case Complained = 'complained';
    case Suppressed = 'suppressed';
    case Cancelled = 'cancelled';

    /** Bu durumdan sonra mesaj gönderim hattında yeniden işlenmez. */
    public function isTerminal(): bool
    {
        return ! in_array($this, [self::Queued, self::Sending], true);
    }

    /**
     * Geçerli geçiş tablosu: durum geriye gitmez (örn. `delivered` sonrası gelen geç bir `sent` olayı yok sayılır).
     *
     * @return list<self>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Queued => [self::Sending, self::Sent, self::Failed, self::Suppressed, self::Cancelled],
            self::Sending => [self::Queued, self::Sent, self::Failed],
            self::Sent => [self::Delivered, self::Failed, self::Bounced, self::Complained],
            self::Delivered => [self::Bounced, self::Complained],
            self::Bounced => [self::Complained],
            self::Failed, self::Complained, self::Suppressed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    public function label(): string
    {
        return __('comms.statuses.'.$this->value);
    }
}

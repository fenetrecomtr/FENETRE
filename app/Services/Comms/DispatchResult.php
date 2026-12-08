<?php

namespace App\Services\Comms;

use App\Models\Comms\OutboundMessage;

/** Bir `dispatch` çağrısının özeti: kaç alıcıya ulaşıldı, hangi gönderim kayıtları oluştu, neler elendi. */
final readonly class DispatchResult
{
    /**
     * @param  list<OutboundMessage>  $messages  Oluşan e-posta/SMS kayıtları
     * @param  list<Decision>  $denied  Elenen kanal kararları (gerekçeli)
     */
    public function __construct(
        public int $recipients = 0,
        public int $notified = 0,
        public array $messages = [],
        public array $denied = [],
        public int $throttled = 0,
        public bool $failed = false,
    ) {}

    public static function failure(): self
    {
        return new self(failed: true);
    }
}

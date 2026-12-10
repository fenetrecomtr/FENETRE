<?php

namespace App\Services\Comms\Mail;

use App\Enums\Comms\MessageChannel;
use App\Services\Comms\Address;
use App\Services\Comms\Drivers\InboundEventLedger;
use App\Services\Comms\Drivers\OutboundMessageLocator;
use App\Services\Comms\MessageStatusRecorder;

/**
 * E-posta olaylarını mesaj durumuna işler: defterde talep et (idempotens) -> mesajı bul -> `MessageStatusRecorder` ile kaydet.
 * Sert bounce/şikayet bastırma listesine alma işini kaydedici yapar. Bilinmeyen mesaj referansı "ignored" olarak izlenir.
 */
class MailEventProcessor
{
    public function __construct(
        private readonly InboundEventLedger $ledger,
        private readonly OutboundMessageLocator $locator,
        private readonly MessageStatusRecorder $recorder,
    ) {}

    /**
     * @param  list<MailEvent>  $events
     * @return array{processed: int, ignored: int, duplicate: int}
     */
    public function process(string $source, array $events): array
    {
        $counts = ['processed' => 0, 'ignored' => 0, 'duplicate' => 0];

        foreach ($events as $event) {
            $row = $this->ledger->claim($source, $event->eventId, json_encode($event, JSON_THROW_ON_ERROR));

            if ($row === null) {
                $counts['duplicate']++;

                continue;
            }

            $message = $this->locator->find(MessageChannel::Mail, $event->messageRef, $event->providerMessageId);

            // Raporun bildirdiği alıcı mesajın alıcısıyla uyuşmuyorsa olay sahte/yanlış sayılır ve yok sayılır.
            if ($message !== null && $event->recipient !== null && ! hash_equals($message->recipient_hash, Address::hash(MessageChannel::Mail, $event->recipient))) {
                $message = null;
            }

            $recorded = $message !== null && $this->recorder->record($message, $event->type, $source.':'.$event->eventId, $event->detail, [], $event->occurredAt);
            $result = $recorded ? InboundEventLedger::PROCESSED : InboundEventLedger::IGNORED;

            $this->ledger->complete($row, $result);
            $counts[$result]++;
        }

        return $counts;
    }
}

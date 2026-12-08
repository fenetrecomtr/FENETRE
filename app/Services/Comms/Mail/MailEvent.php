<?php

namespace App\Services\Comms\Mail;

use App\Enums\Comms\MessageEventType;
use Illuminate\Support\Carbon;

/**
 * Bir e-posta sağlayıcısının (webhook ya da gelen kutusu) bildirdiği tek olay, sağlayıcıdan bağımsız biçimde.
 * `eventId` sağlayıcı olay kimliğidir (idempotens anahtarı); `messageRef` bizim `X-Message-Ref` değerimizdir.
 * `recipient` raporun bildirdiği alıcı adresidir (DSN `Final-Recipient`); doluysa mesajın alıcısıyla eşleşmesi gerekir (sahte rapor koruması).
 */
final readonly class MailEvent
{
    public function __construct(
        public MessageEventType $type,
        public string $eventId,
        public ?string $messageRef = null,
        public ?string $providerMessageId = null,
        public ?string $detail = null,
        public ?Carbon $occurredAt = null,
        public ?string $recipient = null,
    ) {}
}

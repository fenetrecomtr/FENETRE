<?php

namespace App\Services\Support\Inbound;

/**
 * Sunucudan okunan ham ileti: IMAP UID'si ve RFC 822 içeriği.
 *
 * `oversizedBytes` doluysa ileti izin verilen boyutu aştığı için GÖVDESİ İNDİRİLMEMİŞTİR (`raw` boştur); yalnızca
 * sunucunun bildirdiği boyut taşınır ve işleyici iletiyi `message_too_large` olarak kaydeder.
 */
final readonly class RawMailboxMessage
{
    public function __construct(
        public int $uid,
        public string $raw,
        public ?int $oversizedBytes = null,
    ) {}
}

<?php

namespace App\Services\Support\Inbound;

/** Sunucudan okunan ham ileti: IMAP UID'si ve RFC 822 içeriği. */
final readonly class RawMailboxMessage
{
    public function __construct(
        public int $uid,
        public string $raw,
    ) {}
}

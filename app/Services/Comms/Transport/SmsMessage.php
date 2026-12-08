<?php

namespace App\Services\Comms\Transport;

/** Gönderilecek SMS: alıcı E.164 biçimindedir. */
final readonly class SmsMessage
{
    public function __construct(
        public string $to,
        public string $text,
        public string $messageRef,
        public string $encoding = SmsSegments::GSM7,
        public int $segments = 1,
    ) {}
}

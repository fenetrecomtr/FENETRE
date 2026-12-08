<?php

namespace App\Services\Comms\Transport;

/** Gönderilecek e-postanın taşıyıcıya verilen tam hali. */
final readonly class MailEnvelope
{
    /** @param  array<string, string>  $headers  Ek başlıklar (örn. `X-Message-Ref`) */
    public function __construct(
        public string $to,
        public string $subject,
        public string $html,
        public string $text,
        public string $messageRef,
        public array $headers = [],
    ) {}
}

<?php

namespace App\Services\Support\Data;

use App\Enums\Support\TicketChannel;

/** Talebe eklenecek ileti girdisi. */
final readonly class MessageData
{
    public function __construct(
        public string $body,
        public ?string $bodyHtml = null,
        public ?TicketChannel $channel = null,
        public ?string $authorName = null,
        public ?string $authorEmail = null,
        public ?string $emailMessageId = null,
        public ?string $inReplyTo = null,
        public ?string $emailReferences = null,
    ) {}
}

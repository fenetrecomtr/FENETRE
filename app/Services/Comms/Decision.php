<?php

namespace App\Services\Comms;

use App\Enums\Comms\DecisionReason;
use App\Enums\Comms\MessageChannel;

/** Bir alıcı için bir kanalın açık/kapalı kararı ve gerekçesi (günlüğe düşer, test edilebilir). */
final readonly class Decision
{
    public function __construct(
        public MessageChannel $channel,
        public bool $allowed,
        public DecisionReason $reason,
    ) {}
}

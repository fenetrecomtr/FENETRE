<?php

namespace App\Services\Comms\Transport;

use App\Enums\Comms\MessageEventType;
use Illuminate\Support\Carbon;

/** Sağlayıcıdan gelen (itilen ya da çekilen) tek bir teslim raporu; `MessageStatusRecorder` bunu mesaj olayına çevirir. */
final readonly class DeliveryReport
{
    public function __construct(
        public string $providerMessageId,
        public MessageEventType $type,
        public ?string $providerEventId = null,
        public ?string $detail = null,
        public ?Carbon $occurredAt = null,
    ) {}
}

<?php

namespace App\Services\Comms\Drivers;

use App\Enums\Comms\MessageChannel;
use App\Models\Comms\OutboundMessage;

/**
 * Sağlayıcı olayını giden mesaj kaydına bağlar: önce bizim `X-Message-Ref` değerimiz (kayıt `public_id`),
 * yoksa sağlayıcının mesaj kimliği (`provider_message_id`, açı parantezsiz) ile eşleştirir.
 */
class OutboundMessageLocator
{
    public function find(MessageChannel $channel, ?string $messageRef, ?string $providerMessageId): ?OutboundMessage
    {
        $query = OutboundMessage::query()->where('channel', $channel->value);

        if ($messageRef !== null && $messageRef !== '') {
            $found = (clone $query)->where('public_id', $messageRef)->first();

            if ($found !== null) {
                return $found;
            }
        }

        $providerMessageId = trim((string) $providerMessageId, " <>\t\n\r");

        return $providerMessageId === '' ? null : $query->where('provider_message_id', $providerMessageId)->latest('id')->first();
    }
}

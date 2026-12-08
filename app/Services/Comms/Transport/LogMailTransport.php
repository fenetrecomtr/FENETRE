<?php

namespace App\Services\Comms\Transport;

use App\Contracts\Comms\MailTransport;
use App\Enums\Comms\MessageChannel;
use App\Services\Comms\Address;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Geliştirme/test sürücüsü: e-postayı göndermez, yalnız günlüğe yazar. Gövde ve tam adres günlüğe girmez. Üretimde reddedilir (`DevOnlyDriverGuard`). */
class LogMailTransport implements MailTransport
{
    public function name(): string
    {
        return 'log';
    }

    public function send(MailEnvelope $envelope): TransportResult
    {
        if (DevOnlyDriverGuard::blocked()) {
            return TransportResult::permanentFailure($this->name(), DevOnlyDriverGuard::reason($this->name()));
        }

        Log::info('comms.mail.log', [
            'message_ref' => $envelope->messageRef,
            'to' => Address::mask($envelope->to, MessageChannel::Mail),
            'subject' => $envelope->subject,
        ]);

        return TransportResult::accepted($this->name(), 'log-'.Str::lower((string) Str::ulid()));
    }
}

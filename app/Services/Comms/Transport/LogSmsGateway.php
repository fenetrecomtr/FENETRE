<?php

namespace App\Services\Comms\Transport;

use App\Contracts\Comms\SmsGateway;
use App\Enums\Comms\MessageChannel;
use App\Services\Comms\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Geliştirme/test sürücüsü: SMS göndermez, yalnız günlüğe yazar (metin ve tam numara günlüğe girmez). Üretimde reddedilir (`DevOnlyDriverGuard`). */
class LogSmsGateway implements SmsGateway
{
    public function name(): string
    {
        return 'log';
    }

    public function send(SmsMessage $message): SmsResult
    {
        if (DevOnlyDriverGuard::blocked()) {
            return SmsResult::permanentFailure($this->name(), DevOnlyDriverGuard::reason($this->name()));
        }

        Log::info('comms.sms.log', [
            'message_ref' => $message->messageRef,
            'to' => Address::mask($message->to, MessageChannel::Sms),
            'segments' => $message->segments,
            'encoding' => $message->encoding,
        ]);

        return SmsResult::accepted($this->name(), 'log-'.Str::lower((string) Str::ulid()), 'ok');
    }

    public function supportsPush(): bool
    {
        return false;
    }

    public function fetchReports(array $providerIds): array
    {
        return [];
    }

    public function parseCallback(Request $request): ?DeliveryReport
    {
        return null;
    }

    public function balance(): ?string
    {
        return null;
    }

    public function validateConfiguration(): array
    {
        return DevOnlyDriverGuard::blocked() ? [DevOnlyDriverGuard::reason($this->name())] : [];
    }
}

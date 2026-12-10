<?php

namespace App\Services\Comms\Transport;

use App\Contracts\Comms\SmsGateway;
use Illuminate\Http\Request;

/** Hiçbir şey göndermeyen SMS sürücüsü: kabul eder ve atar. Üretimde reddedilir (`DevOnlyDriverGuard`). */
class NullSmsGateway implements SmsGateway
{
    public function name(): string
    {
        return 'null';
    }

    public function send(SmsMessage $message): SmsResult
    {
        if (DevOnlyDriverGuard::blocked()) {
            return SmsResult::permanentFailure($this->name(), DevOnlyDriverGuard::reason($this->name()));
        }

        return SmsResult::accepted($this->name());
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

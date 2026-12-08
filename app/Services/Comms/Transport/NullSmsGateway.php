<?php

namespace App\Services\Comms\Transport;

use App\Contracts\Comms\SmsGateway;
use Illuminate\Http\Request;

/** Hiçbir şey göndermeyen SMS sürücüsü: kabul eder ve atar. */
class NullSmsGateway implements SmsGateway
{
    public function name(): string
    {
        return 'null';
    }

    public function send(SmsMessage $message): SmsResult
    {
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
        return [];
    }
}

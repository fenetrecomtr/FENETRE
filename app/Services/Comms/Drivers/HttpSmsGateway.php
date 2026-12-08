<?php

namespace App\Services\Comms\Drivers;

use App\Contracts\Comms\SmsGateway;
use App\Services\Comms\Transport\DeliveryReport;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * HTTP tabanlı SMS sağlayıcıları için ortak iskelet (SDK kullanılmaz). Yeni bir sağlayıcı bu sınıftan türetilir ve
 * yalnız `name()`, `send()` ile gerekiyorsa rapor/bakiye/doğrulama uçlarını yazar; zaman aşımı ve istemci ayarı tek yerdedir.
 * Varsayılanlar "push yok, rapor çekme yok, bakiye yok" sağlayıcısıdır.
 */
abstract class HttpSmsGateway implements SmsGateway
{
    /** Sağlayıcı çağrısı için saniye cinsinden zaman aşımı. */
    protected const TIMEOUT_SECONDS = 10;

    protected function http(): PendingRequest
    {
        return Http::acceptJson()->asJson()->timeout(self::TIMEOUT_SECONDS)->connectTimeout(5);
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
}

<?php

namespace App\Services\Support\Erp;

use App\Services\Support\Erp\Exceptions\SupportErpException;
use Illuminate\Support\Facades\RateLimiter;

/** Doğrulanmış lisans başına saatlik oran sınırları (yeni talep, yanıt, okuma). */
class ErpRateLimiter
{
    public const NEW_TICKET = 'new_ticket';

    public const REPLY = 'reply';

    public const READ = 'read';

    private const WINDOW_SECONDS = 3600;

    /** @throws SupportErpException Sınır aşıldığında `429` ve `Retry-After`. */
    public function hit(ErpLicenseContext $context, string $bucket): void
    {
        $key = 'support-erp:license:'.$bucket.':'.$context->license->getKey();

        if (RateLimiter::tooManyAttempts($key, $this->limit($bucket))) {
            throw SupportErpException::rateLimited(RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, self::WINDOW_SECONDS);
    }

    private function limit(string $bucket): int
    {
        return (int) config('support.erp.limits.'.match ($bucket) {
            self::NEW_TICKET => 'new_ticket_per_license_hour',
            self::REPLY => 'reply_per_license_hour',
            default => 'read_per_license_hour',
        });
    }
}

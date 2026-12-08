<?php

namespace App\Services\Licensing;

use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseEndpoint;
use App\Models\LicenseCheckLog;
use App\Services\Licensing\Exceptions\LicenseApiException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Her lisans API çağrısı için tek satır istek günlüğü yazar (salt-ekleme). Ham lisans anahtarı ASLA yazılmaz;
 * yalnızca sunulan anahtarın SHA-256 özeti tutulur. İstemci kaynaklı metinler temizlenir ve kırpılır.
 * Günlük yazımı hata verirse çağrı etkilenmez (hata raporlanır).
 */
final class LicenseCallRecorder
{
    /** Aynı IP için `rate_limited` günlüğü en çok bu aralıkta bir yazılır (günlük taşmasın). */
    private const RATE_LIMITED_LOG_SECONDS = 60;

    /** Aynı IP için `validation_failed` günlüğü dakikada en çok bu kadar satır yazar (günlük şişmesin). */
    private const VALIDATION_LOGS_PER_MINUTE = 5;

    public function __construct(private readonly LicenseKeyGenerator $keys) {}

    public function record(Request $request, Response $response, LicenseEndpoint $endpoint, int $durationMs): void
    {
        $call = CallRecord::of($request);
        $outcome = $call->outcome ?? $this->outcomeOf($request, $response);
        $ip = $request->ip() ?? '0.0.0.0';

        if ($outcome === CheckOutcome::RateLimited && ! Cache::add('license:rate-limited-log:'.$ip, true, self::RATE_LIMITED_LOG_SECONDS)) {
            return;
        }

        if ($outcome === CheckOutcome::ValidationFailed && ! RateLimiter::attempt('license:validation-log:'.$ip, self::VALIDATION_LOGS_PER_MINUTE, fn (): bool => true, 60)) {
            return;
        }

        try {
            $log = new LicenseCheckLog([
                'endpoint' => $endpoint,
                'key_hash' => $this->keyHash($request),
                'domain' => LogText::clean($request->input('domain'), DomainName::MAX_LENGTH),
                'outcome' => $outcome,
                'http_status' => $response->getStatusCode(),
                'client_version' => RequestContext::fromRequest($request)->clientVersion,
                'ip' => $ip,
                'user_agent' => LogText::clean($request->userAgent(), 255),
                'request_id' => (string) $request->attributes->get(RequestContext::REQUEST_ID_ATTRIBUTE),
                'duration_ms' => $durationMs,
            ]);
            $log->license_id = $call?->licenseId;
            $log->activation_id = $call?->activationId;
            $log->release_id = $call?->releaseId;
            $log->save();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    /** Hata cevaplarında sonuç: istisnanın bıraktığı değer, yoksa HTTP durum kodundan türetilen değer. */
    private function outcomeOf(Request $request, Response $response): CheckOutcome
    {
        $fromException = $request->attributes->get(LicenseApiException::OUTCOME_ATTRIBUTE);

        if ($fromException instanceof CheckOutcome) {
            return $fromException;
        }

        return match ($response->getStatusCode()) {
            400, 413, 415, 422 => CheckOutcome::ValidationFailed,
            403 => CheckOutcome::LinkInvalid,
            404 => CheckOutcome::NotFound,
            429 => CheckOutcome::RateLimited,
            503 => CheckOutcome::SigningUnavailable,
            default => CheckOutcome::Error,
        };
    }

    /** Sunulan anahtarın özeti; anahtar yok/geçersiz tipteyse null. Ham değer asla saklanmaz. */
    private function keyHash(Request $request): ?string
    {
        $key = $request->input('key');

        return is_string($key) && $key !== '' && strlen($key) <= 512 ? $this->keys->hash($key) : null;
    }
}

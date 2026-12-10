<?php

namespace App\Services\Monitoring\Probe;

use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\ProbeOutcome;
use App\Support\Monitoring\Thresholds;
use Carbon\CarbonImmutable;
use GuzzleHttp\TransferStats;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Tek bir hedefe güvenli HTTP(S) denetimi yapar ve `ProbeResultDto` döndürür; hiçbir hatayı istisna olarak sızdırmaz.
 *
 * Güvenlik: adres her zaman `SsrfGuard` ile doğrulanıp bağlantı o IP'ye sabitlenir; sertifika doğrulaması
 * kapatılamaz; yönlendirmeler elle izlenir (en çok {@see self::MAX_REDIRECTS}, yalnız aynı alan adı, https'ten
 * http'ye düşme yok); çerez, kimlik bilgisi ve yetki başlığı gönderilmez; gövde en çok {@see self::BODY_LIMIT_BYTES}
 * okunur ve yalnız anahtar sözcük için okunur.
 */
class ProbeRunner
{
    public const MAX_REDIRECTS = 3;

    public const BODY_LIMIT_BYTES = 65536;

    private const CONNECT_TIMEOUT_SECONDS = 5;

    private const REDIRECT_STATUSES = [301, 302, 303, 307, 308];

    public function __construct(
        private readonly SsrfGuard $guard,
        private readonly TlsExpiryReader $tls,
    ) {}

    public function run(ProbeTarget $target, Thresholds $thresholds, bool $isRetry = false, bool $refreshTls = false): ProbeResultDto
    {
        $at = CarbonImmutable::now();
        $started = hrtime(true);
        $address = null;

        try {
            $address = $this->guard->assertPublicAddress($target->host);

            return $this->execute($target, $thresholds, $address, $at, $started, $isRetry, $refreshTls);
        } catch (ProbeException $exception) {
            return ProbeResultDto::failed($exception->failure, $at, $this->elapsedMs($started), $address?->ip)->withRetry($isRetry);
        } catch (Throwable) {
            return ProbeResultDto::failed(ProbeFailure::Unknown, $at, $this->elapsedMs($started), $address?->ip)->withRetry($isRetry);
        }
    }

    /** @throws ProbeException */
    private function execute(ProbeTarget $target, Thresholds $thresholds, ResolvedAddress $address, CarbonImmutable $at, int $started, bool $isRetry, bool $refreshTls): ProbeResultDto
    {
        $url = $target->url;
        $scheme = $target->scheme;
        $stats = [];
        $hops = 0;
        $body = null;
        $hopStartedMs = 0;

        do {
            $remaining = $target->timeoutSeconds - intdiv($this->elapsedMs($started), 1000);

            if ($remaining < 1) {
                throw new ProbeException(ProbeFailure::Timeout);
            }

            $hopStartedMs = $this->elapsedMs($started);
            $response = $this->send($target, $url, $address, $remaining, $stats, $body);
            $status = $response->status();
            $followed = in_array($status, self::REDIRECT_STATUSES, true) && ! $target->expectedStatus->matches($status);

            if ($followed) {
                if (++$hops > self::MAX_REDIRECTS) {
                    throw new ProbeException(ProbeFailure::Redirect, 'Too many redirects.');
                }

                [$url, $scheme] = $this->nextHop($target, $url, $scheme, (string) $response->header('Location'));
            }
        } while ($followed);

        // İlk bayt süresi: son isteğin başlangıcı + cURL'ün ilk bayt ölçümü; ölçüm yoksa (taşıyıcı sağlamıyorsa) toplam süreye düşer.
        $ttfbMs = isset($stats['ttfb']) ? $hopStartedMs + $stats['ttfb'] : $this->elapsedMs($started);
        $failure = $this->verify($target, $response, $status, $body);
        $latencyMs = $this->elapsedMs($started);

        $expiresAt = $scheme === 'https' ? $this->tlsExpiry($address, $target, $refreshTls) : null;

        return new ProbeResultDto(
            outcome: $failure === null ? $thresholds->classify($latencyMs) : ProbeOutcome::Fail,
            checkedAt: $at,
            failure: $failure,
            httpStatus: $status,
            latencyMs: $latencyMs,
            ttfbMs: $ttfbMs,
            dnsMs: $stats['dns'] ?? null,
            connectMs: $stats['connect'] ?? null,
            tlsMs: $stats['tls'] ?? null,
            resolvedIp: $address->ip,
            tlsExpiresAt: $expiresAt,
            isRetry: $isRetry,
        );
    }

    /**
     * Durum kodu ve (varsa) anahtar sözcük denetimi; başarısızlık nedeni ya da başarıda null.
     */
    private function verify(ProbeTarget $target, Response $response, int $status, ?CappedBodyStream $capped): ?ProbeFailure
    {
        if (! $target->expectedStatus->matches($status)) {
            return ProbeFailure::HttpStatus;
        }

        if ($target->keyword === null) {
            return null;
        }

        $body = (string) $response->toPsrResponse()->getBody();
        $oversized = $capped?->truncated() === true || strlen($body) > self::BODY_LIMIT_BYTES;

        if (str_contains(substr($body, 0, self::BODY_LIMIT_BYTES), $target->keyword)) {
            return null;
        }

        return $oversized ? ProbeFailure::BodyTooLarge : ProbeFailure::Keyword;
    }

    /**
     * @param  array<string, int>  $stats  Ölçülen DNS/bağlantı/TLS/ilk bayt süreleri (milisaniye) buraya yazılır.
     * @param  CappedBodyStream|null  $capped  Gövde sınırlı akış (anahtar sözcük denetimi için) buraya yazılır.
     *
     * @param-out CappedBodyStream $capped
     *
     * @throws ProbeException
     */
    private function send(ProbeTarget $target, string $url, ResolvedAddress $address, int $timeoutSeconds, array &$stats, ?CappedBodyStream &$capped = null): Response
    {
        // `stream` seçeneği KULLANILMAZ: Guzzle isteği StreamHandler'a yönlendirir ve o işleyici `curl`
        // seçeneğini (IP sabitleme) reddeder. Gövde sınırı özel bir `sink` ile uygulanır.
        $capped = new CappedBodyStream(self::BODY_LIMIT_BYTES);
        $options = [
            'sink' => $capped,
            'on_stats' => function (TransferStats $transfer) use (&$stats): void {
                $stats = $this->timings($transfer);
            },
        ];

        if ($address->host !== $address->ip) {
            // IP sabitleme yapılamıyorsa istek GÖNDERİLMEZ: aksi halde ana makine adı yeniden çözülür ve DNS
            // yeniden bağlama (rebinding) ile SSRF koruması aşılabilirdi.
            if (! defined('CURLOPT_RESOLVE')) {
                throw new ProbeException(ProbeFailure::BlockedTarget, 'The cURL extension is required to pin the probe connection.');
            }

            // Bağlantıyı doğruladığımız IP'ye sabitler: istek anında ikinci bir DNS sorgusu yapılmaz. Her iki
            // varsayılan port da sabitlenir; http'den https'e yönlendirme yeni bir DNS sorgusuna fırsat vermez.
            $ports = array_unique([80, 443, (int) (parse_url($url, PHP_URL_PORT) ?: 443)]);
            $options['curl'] = [CURLOPT_RESOLVE => array_map(
                fn (int $port): string => $address->host.':'.$port.':'.$address->ip,
                $ports,
            )];
        }

        try {
            return Http::withHeaders(['User-Agent' => $this->userAgent(), 'Accept' => '*/*'])
                ->withoutRedirecting()
                ->connectTimeout(min($timeoutSeconds, self::CONNECT_TIMEOUT_SECONDS))
                ->timeout($timeoutSeconds)
                ->withOptions($options)
                ->send($target->requestMethod(), $url);
        } catch (ConnectionException $exception) {
            throw new ProbeException($this->classify($exception->getMessage()), $exception->getMessage());
        }
    }

    /**
     * Yönlendirmenin hedefini doğrular: aynı alan adı, varsayılan port, https'ten http'ye düşme yok.
     *
     * @return array{0: string, 1: string} Yeni adres ve şema
     *
     * @throws ProbeException
     */
    private function nextHop(ProbeTarget $target, string $currentUrl, string $currentScheme, string $location): array
    {
        if ($location === '') {
            throw new ProbeException(ProbeFailure::Redirect, 'Redirect without a Location header.');
        }

        $next = parse_url($this->absolute($location, $currentUrl, $currentScheme, $target->host));

        $scheme = strtolower((string) ($next['scheme'] ?? ''));
        $host = strtolower(trim((string) ($next['host'] ?? ''), '[]'));

        $downgrade = $currentScheme === 'https' && $scheme === 'http';
        $unsupported = ! in_array($scheme, ['http', 'https'], true);

        if ($host !== $target->host || isset($next['port']) || isset($next['user']) || $downgrade || $unsupported) {
            throw new ProbeException(ProbeFailure::Redirect, 'Redirect to a different target.');
        }

        return [$scheme.'://'.ProbeTargetResolver::authority($host).($next['path'] ?? '/').(isset($next['query']) ? '?'.$next['query'] : ''), $scheme];
    }

    /** `Location` değerini mutlak adrese çevirir (mutlak, şemasız `//host`, kök-göreli ve göreli biçimler). */
    private function absolute(string $location, string $currentUrl, string $currentScheme, string $host): string
    {
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $location) === 1) {
            return $location;
        }

        if (str_starts_with($location, '//')) {
            return $currentScheme.':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $currentScheme.'://'.ProbeTargetResolver::authority($host).$location;
        }

        $directory = Str::beforeLast((string) parse_url($currentUrl, PHP_URL_PATH), '/');

        return $currentScheme.'://'.ProbeTargetResolver::authority($host).$directory.'/'.$location;
    }

    /** Bağlantı hatası iletisinden (`cURL error N`) başarısızlık nedenini çıkarır. */
    private function classify(string $message): ProbeFailure
    {
        $code = preg_match('/cURL error (\d+)/', $message, $match) === 1 ? (int) $match[1] : null;

        return match (true) {
            $code === 6 => ProbeFailure::Dns,
            $code === 28 => ProbeFailure::Timeout,
            in_array($code, [35, 51, 53, 54, 58, 59, 60, 64, 66, 77, 80, 82, 83, 90, 91], true) => ProbeFailure::Tls,
            $code !== null => ProbeFailure::Connect,
            stripos($message, 'timed out') !== false => ProbeFailure::Timeout,
            stripos($message, 'resolve host') !== false => ProbeFailure::Dns,
            stripos($message, 'ssl') !== false || stripos($message, 'certificate') !== false => ProbeFailure::Tls,
            default => ProbeFailure::Connect,
        };
    }

    /** @return array{dns?: int, connect?: int, tls?: int, ttfb?: int} */
    private function timings(TransferStats $transfer): array
    {
        $dns = $this->seconds($transfer->getHandlerStat('namelookup_time'));
        $connected = $this->seconds($transfer->getHandlerStat('connect_time'));
        $secured = $this->seconds($transfer->getHandlerStat('appconnect_time'));
        $firstByte = $this->seconds($transfer->getHandlerStat('starttransfer_time'));

        return array_filter([
            'dns' => $dns,
            'connect' => $connected !== null && $dns !== null ? max(0, $connected - $dns) : null,
            'tls' => $secured !== null && $connected !== null && $secured > 0 ? max(0, $secured - $connected) : null,
            'ttfb' => $firstByte !== null && $firstByte > 0 ? $firstByte : null,
        ], fn (?int $value): bool => $value !== null);
    }

    /** Saniye cinsinden ölçümü milisaniyeye çevirir; ölçüm yoksa null. */
    private function seconds(mixed $value): ?int
    {
        return is_numeric($value) ? (int) round($value * 1000) : null;
    }

    private function tlsExpiry(ResolvedAddress $address, ProbeTarget $target, bool $refresh): ?CarbonImmutable
    {
        try {
            return $this->tls->read($address, min($target->timeoutSeconds, self::CONNECT_TIMEOUT_SECONDS), $refresh);
        } catch (Throwable) {
            return null;
        }
    }

    private function elapsedMs(int $started): int
    {
        return intdiv(hrtime(true) - $started, 1_000_000);
    }

    /** Denetimi yapan istemci kimliği: şablon ve site adı ayardan gelir, koda marka yazılmaz. */
    private function userAgent(): string
    {
        return str_replace(
            '{app}',
            Str::slug((string) config('app.name', 'monitor')),
            (string) config('monitoring.user_agent_template', '{app}-monitor/1.0'),
        );
    }
}

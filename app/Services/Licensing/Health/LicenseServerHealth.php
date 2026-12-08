<?php

namespace App\Services\Licensing\Health;

use App\Services\Licensing\Http\ProxyMisconfigurationSignal;
use App\Services\Licensing\SigningKeyManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Lisans sunucusunun kendi kendine kesinti riski denetimi. Her sorun `{code, severity}` döner; boş liste sağlıklıdır.
 *
 *  - `signing_*`: imza anahtarı dizini/dosyaları (yoksa tüm lisanslar 503 alır);
 *  - `app_url_*`: `APP_URL` https değil/yerel (indirme adresleri ERP'nin "aynı kaynak, https" denetiminde reddedilir);
 *  - `proxy_untrusted`: vekil başlıkları geliyor ama `TRUSTED_PROXIES` boş (oran sınırları herkesi tek IP yapar);
 *  - `clock_*`: sunucu saati. Saat kayarsa ERP istemcileri bütün cevapları (24 sa / 300 sn pencere) reddeder.
 *
 * Saat kaynakları: veritabanı saati (her zaman) ve isteğe bağlı harici kaynağın `Date` başlığı
 * (`licensing.health.time_source_url`).
 */
final class LicenseServerHealth
{
    public const SEVERITY_ERROR = 'error';

    public const SEVERITY_WARNING = 'warning';

    public function __construct(private readonly SigningKeyManager $keys) {}

    /** @return list<array{code: string, severity: string, detail?: string}> */
    public function issues(): array
    {
        return [
            ...$this->keyIssues(),
            ...$this->urlIssues(),
            ...$this->proxyIssues(),
            ...$this->clockIssues(),
        ];
    }

    /** @return list<array{code: string, severity: string, detail?: string}> */
    private function keyIssues(): array
    {
        return array_map(
            fn (array $issue): array => ['code' => 'signing_'.$issue['code'], 'severity' => self::SEVERITY_ERROR, 'detail' => (string) $issue['kid']],
            $this->keys->health(),
        );
    }

    /** @return list<array{code: string, severity: string}> */
    private function urlIssues(): array
    {
        if (! app()->isProduction()) {
            return [];
        }

        $url = (string) config('app.url');
        $host = (string) parse_url($url, PHP_URL_HOST);
        $issues = [];

        if (! str_starts_with(strtolower($url), 'https://')) {
            $issues[] = ['code' => 'app_url_not_https', 'severity' => self::SEVERITY_ERROR];
        }

        if (in_array($host, ['', 'localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.test') || str_ends_with($host, '.localhost')) {
            $issues[] = ['code' => 'app_url_local', 'severity' => self::SEVERITY_ERROR];
        }

        return $issues;
    }

    /** @return list<array{code: string, severity: string}> */
    private function proxyIssues(): array
    {
        return ProxyMisconfigurationSignal::raised() ? [['code' => 'proxy_untrusted', 'severity' => self::SEVERITY_WARNING]] : [];
    }

    /** @return list<array{code: string, severity: string, detail?: string}> */
    private function clockIssues(): array
    {
        $tolerance = max(1, (int) config('licensing.health.max_clock_skew_seconds', 30));
        $issues = [];

        $databaseSkew = $this->databaseSkewSeconds();

        if ($databaseSkew !== null && abs($databaseSkew) > $tolerance) {
            $issues[] = ['code' => 'clock_database_skew', 'severity' => self::SEVERITY_WARNING, 'detail' => (string) $databaseSkew];
        }

        $source = config('licensing.health.time_source_url');

        if (is_string($source) && str_starts_with($source, 'https://')) {
            $skew = $this->externalSkewSeconds($source);

            if ($skew === null) {
                $issues[] = ['code' => 'clock_source_unreachable', 'severity' => self::SEVERITY_WARNING];
            } elseif (abs($skew) > $tolerance) {
                $issues[] = ['code' => 'clock_skew', 'severity' => self::SEVERITY_ERROR, 'detail' => (string) $skew];
            }
        }

        return $issues;
    }

    /** Uygulama saati eksi veritabanı saati (saniye); okunamazsa null. */
    private function databaseSkewSeconds(): ?int
    {
        try {
            $row = DB::selectOne('select unix_timestamp() as ts');
        } catch (\Throwable) {
            return null;
        }

        return $row === null ? null : (int) (now()->getTimestamp() - (int) $row->ts);
    }

    /** Uygulama saati eksi harici kaynağın `Date` başlığı (saniye); alınamazsa null. */
    private function externalSkewSeconds(string $url): ?int
    {
        try {
            $date = Http::timeout(5)->head($url)->header('Date');
        } catch (\Throwable) {
            return null;
        }

        $timestamp = $date === '' ? false : strtotime($date);

        return $timestamp === false ? null : now()->getTimestamp() - $timestamp;
    }
}

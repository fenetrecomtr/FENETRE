<?php

namespace App\Services\Api;

use App\Settings\ApiSettings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Spatie\LaravelSettings\Exceptions\MissingSettings;

/**
 * API çalışma ayarlarının tek okuma noktası. Değerler `config/api.php` altındaki anahtarlardan gelir;
 * anahtar tanımlı değilse burada belgelenen güvenli varsayılan geçerlidir (kod başka yerde sayı tekrarlamaz).
 * Panelden yönetilen yedi değer (`ApiSettings`) önce okunur; ayar tablosu yoksa (kurulum öncesi) config'e düşülür.
 */
final class ApiOptions
{
    /** Panel ayarı anlık görüntüsünün önbellek anahtarı; `ManageApiSettings` kaydında silinir. */
    public const SNAPSHOT_KEY = 'api.settings.snapshot';

    /**
     * Panel ayarının değeri; kayıt/tablo yoksa null (çağıran config'e düşer).
     */
    private static function stored(string $key): mixed
    {
        try {
            $snapshot = Cache::rememberForever(self::SNAPSHOT_KEY, fn (): array => app(ApiSettings::class)->toArray());
        } catch (QueryException|MissingSettings) {
            return null;
        }

        return $snapshot[$key] ?? null;
    }

    /** API kapalıysa kimlik doğrulamalı tüm uçlar 503 döner; kimliksiz `ping` ve `openapi.json` bilinçli olarak açık kalır (durum yoklaması ve belge). */
    public static function enabled(): bool
    {
        return (bool) (self::stored('enabled') ?? config('api.enabled', true));
    }

    /** Jeton için varsayılan ömür (gün). */
    public static function tokenDefaultDays(): int
    {
        return max(1, (int) (self::stored('token_default_days') ?? config('api.token_default_days', 90)));
    }

    /** Jeton için üst ömür sınırı (gün). */
    public static function tokenMaxDays(): int
    {
        return max(self::tokenDefaultDays(), (int) (self::stored('token_max_days') ?? config('api.token_max_days', 365)));
    }

    /** Yeni jetonlar için IP izin listesi zorunlu mu? */
    public static function requireIpAllowlist(): bool
    {
        return (bool) (self::stored('require_ip_allowlist') ?? config('api.require_ip_allowlist', false));
    }

    /** Jeton başına dakikalık istek sınırı. */
    public static function rateLimitPerMinute(): int
    {
        return max(1, (int) (self::stored('rate_limit_per_minute') ?? config('api.rate_limit_per_minute', 120)));
    }

    /** Aynı IP'den dakikada kaç başarısız kimlik doğrulama sonrası engelleneceği. */
    public static function authFailureLimitPerMinute(): int
    {
        return max(1, (int) config('api.auth_failure_limit_per_minute', 20));
    }

    /** OpenAPI belgesi kimlik doğrulamasız herkese açık mı? */
    public static function docsPublic(): bool
    {
        return (bool) config('api.docs_public', true);
    }

    /** İstek günlüğü saklama süresi (gün). */
    public static function logRetentionDays(): int
    {
        return max(1, (int) config('api.log_retention_days', 30));
    }

    /** Sayfa başına varsayılan ve en çok kayıt. */
    public static function defaultPerPage(): int
    {
        return max(1, (int) config('api.per_page_default', 25));
    }

    public static function maxPerPage(): int
    {
        return max(self::defaultPerPage(), (int) config('api.per_page_max', 100));
    }

    /** Idempotency-Key kayıtlarının saklama süresi (saat). */
    public static function idempotencyTtlHours(): int
    {
        return max(1, (int) config('api.idempotency_ttl_hours', 24));
    }

    /** Giden webhook'lar açık mı? */
    public static function webhooksEnabled(): bool
    {
        return (bool) (self::stored('webhooks_enabled') ?? config('api.webhooks.enabled', true));
    }

    /** En çok kaç webhook ucu tanımlanabilir. */
    public static function webhookMaxEndpoints(): int
    {
        return max(1, (int) (self::stored('webhooks_max_endpoints') ?? config('api.webhooks.max_endpoints', 10)));
    }

    /** Webhook teslimat zaman aşımı (saniye). */
    public static function webhookTimeoutSeconds(): int
    {
        return max(1, (int) config('api.webhooks.timeout_seconds', 10));
    }

    /**
     * Webhook hedefinde düz http ve özel ağ adreslerine yalnız yerel/test ortamında izin verilir.
     * Üretim ortamı bu bayrakla gevşetilemez.
     */
    public static function webhookAllowInsecureTargets(): bool
    {
        return app()->environment(['local', 'testing']) && (bool) config('api.webhooks.allow_insecure_targets', false);
    }

    /** Bu kadar ardışık başarısız teslimattan sonra uç otomatik pasifleşir. */
    public static function webhookDisableAfterFailures(): int
    {
        return max(1, (int) config('api.webhooks.disable_after_failures', 20));
    }

    /**
     * Teslimat yeniden deneme beklemeleri (saniye); dizi uzunluğu = ilk denemeden sonraki en çok yeniden deneme sayısı.
     *
     * @return list<int>
     */
    public static function webhookBackoff(): array
    {
        /** @var list<int> $schedule */
        $schedule = array_values(array_map('intval', (array) config('api.webhooks.backoff_seconds', [60, 300, 1800, 7200, 21600])));

        return $schedule;
    }

    /** Teslimat yükünün (kişisel veri içerebilir) saklama süresi (gün). */
    public static function webhookPayloadRetentionDays(): int
    {
        return max(1, (int) config('api.webhooks.payload_retention_days', 30));
    }

    /** Teslimat kayıtlarının saklama süresi (gün). */
    public static function webhookDeliveryRetentionDays(): int
    {
        return max(self::webhookPayloadRetentionDays(), (int) config('api.webhooks.delivery_retention_days', 180));
    }
}

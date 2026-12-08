<?php

namespace App\Models\Api;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Services\Api\ApiOptions;
use App\Services\Webhooks\WebhookEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Giden webhook ucu. Gizli anahtar `encrypted` cast ile saklanır, `hidden` olduğundan serileştirmede çıkmaz
 * ve etkinlik günlüğünde (açık alan listesi) yer almaz.
 *
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property string $url
 * @property string|null $description
 * @property string $secret
 * @property string|null $secret_previous
 * @property Carbon|null $secret_previous_expires_at
 * @property bool $is_active
 * @property string|null $disabled_reason
 * @property Carbon|null $disabled_at
 * @property int $consecutive_failures
 * @property Carbon|null $last_success_at
 * @property Carbon|null $last_failure_at
 * @property string $api_version
 */
class WebhookEndpoint extends Model
{
    use HasPublicId, LogsModelActivity, SoftDeletes, TracksAuthors;

    /** Otomatik/elle pasifleştirme nedenleri. */
    public const DISABLED_MANUAL = 'manual';

    public const DISABLED_FAILURES = 'failures';

    public const DISABLED_SSRF = 'ssrf';

    protected static string $activityLogName = 'api';

    /** @var list<string> Günlüğe giren alanlar (açık liste; gizli anahtarlar ASLA girmez). */
    protected static array $activityLogAttributes = ['name', 'url', 'description', 'is_active', 'disabled_reason', 'api_version'];

    protected $fillable = ['name', 'url', 'description', 'is_active', 'api_version'];

    protected $hidden = ['secret', 'secret_previous'];

    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'secret_previous' => 'encrypted',
            'secret_previous_expires_at' => 'datetime',
            'is_active' => 'boolean',
            'disabled_at' => 'datetime',
            'last_success_at' => 'datetime',
            'last_failure_at' => 'datetime',
            'consecutive_failures' => 'integer',
        ];
    }

    /** @return HasMany<WebhookEndpointEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(WebhookEndpointEvent::class);
    }

    /** @return HasMany<WebhookDelivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    /** Uç bu olaya abone mi? */
    public function subscribesTo(WebhookEventType $event): bool
    {
        return $this->events()->where('event', $event->value)->exists();
    }

    /**
     * Abone olunan olayları değiştirir (verilen liste son durumdur).
     *
     * @param  list<string>  $events
     */
    public function syncEvents(array $events): void
    {
        $valid = array_values(array_unique(array_filter($events, static fn (string $event): bool => WebhookEventType::tryFrom($event) !== null)));

        $this->events()->whereNotIn('event', $valid)->delete();

        foreach ($valid as $event) {
            $this->events()->firstOrCreate(['event' => $event]);
        }
    }

    /** Başarılı teslimat: ardışık hata sayacı sıfırlanır. */
    public function recordSuccess(): void
    {
        $this->forceFill(['consecutive_failures' => 0, 'last_success_at' => now()])->saveQuietly();
    }

    /**
     * Başarısız teslimat denemesi: sayaç artar; eşik aşılırsa uç otomatik pasifleşir.
     *
     * @return bool Uç bu çağrıyla pasifleştiyse true.
     */
    public function recordFailure(): bool
    {
        // Sayaç veritabanında atomik artar: eşzamanlı işçilerin bellekteki değeri üzerine yazması artışları kaybettirmez.
        $this->newQueryWithoutScopes()->whereKey($this->getKey())->increment('consecutive_failures', 1, ['last_failure_at' => now()]);

        // Pasifleştirme de tek koşullu güncellemedir: eşiği aynı anda aşan işçilerden yalnız biri "pasifleştirdim" döner
        // (yöneticilere tek bildirim gider).
        $disabled = $this->newQueryWithoutScopes()
            ->whereKey($this->getKey())
            ->where('is_active', true)
            ->where('consecutive_failures', '>=', ApiOptions::webhookDisableAfterFailures())
            ->update(['is_active' => false, 'disabled_reason' => self::DISABLED_FAILURES, 'disabled_at' => now()]) === 1;

        $this->refresh();

        return $disabled;
    }

    /** Ucu pasifleştirir; yeniden etkinleştirmek `enable()` ile yapılır. */
    public function disable(string $reason): void
    {
        $this->forceFill(['is_active' => false, 'disabled_reason' => $reason, 'disabled_at' => now()])->saveQuietly();
    }

    /** Ucu etkinleştirir ve hata sayacını sıfırlar. */
    public function enable(): void
    {
        $this->forceFill(['is_active' => true, 'disabled_reason' => null, 'disabled_at' => null, 'consecutive_failures' => 0])->saveQuietly();
    }

    /** `active`, `disabled` (elle) veya `auto_disabled` (hata/SSRF). */
    public function statusKey(): string
    {
        return match (true) {
            $this->is_active => 'active',
            $this->disabled_reason === self::DISABLED_MANUAL || $this->disabled_reason === null => 'disabled',
            default => 'auto_disabled',
        };
    }
}

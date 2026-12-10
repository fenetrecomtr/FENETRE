<?php

namespace App\Models;

use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseEndpoint;
use App\Models\Concerns\HasPublicId;
use App\Services\Licensing\LicenseOptions;
use Database\Factories\LicenseCheckLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Lisans API çağrı günlüğü: SALT-EKLEME. Satır oluşturulduktan sonra değiştirilemez/silinemez;
 * yalnızca saklama süresi dolunca `model:prune` ile toplu budanır. Ham lisans anahtarı hiçbir sütunda yoktur.
 *
 * @property LicenseEndpoint $endpoint
 * @property CheckOutcome $outcome
 * @property int|null $license_id
 * @property int|null $activation_id
 * @property int|null $release_id
 */
#[Fillable(['endpoint', 'license_id', 'activation_id', 'release_id', 'key_hash', 'domain', 'outcome', 'http_status', 'client_version', 'ip', 'user_agent', 'request_id', 'duration_ms'])]
class LicenseCheckLog extends Model
{
    /** @use HasFactory<LicenseCheckLogFactory> */
    use HasFactory, HasPublicId, MassPrunable;

    /** Salt-ekleme tablosu: yalnızca `created_at` vardır. */
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('License check logs are append-only.');
        });

        static::deleting(function (): never {
            throw new LogicException('License check logs are append-only.');
        });
    }

    protected function casts(): array
    {
        return [
            'endpoint' => LicenseEndpoint::class,
            'outcome' => CheckOutcome::class,
            'http_status' => 'integer',
            'duration_ms' => 'integer',
        ];
    }

    /** @return Builder<static> Saklama süresini aşan satırlar (süre ayardan gelir). */
    public function prunable(): Builder
    {
        $days = app(LicenseOptions::class)->checkLogRetentionDays();

        return static::query()->where('created_at', '<', now()->subDays($days));
    }

    /** @return BelongsTo<License, $this> */
    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    /** @return BelongsTo<LicenseActivation, $this> */
    public function activation(): BelongsTo
    {
        return $this->belongsTo(LicenseActivation::class);
    }

    /** @return BelongsTo<LicenseRelease, $this> */
    public function release(): BelongsTo
    {
        return $this->belongsTo(LicenseRelease::class);
    }
}

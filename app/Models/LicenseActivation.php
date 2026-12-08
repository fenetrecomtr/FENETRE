<?php

namespace App\Models;

use App\Enums\Licensing\ActivationStatus;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Database\Factories\LicenseActivationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Bir lisansın bir alan adına bağı. Silinmez: sıfırlanan bağ `released` olur ve kayıt izlenebilirlik için kalır.
 *
 * @property ActivationStatus $status
 * @property Carbon $first_activated_at
 * @property Carbon $last_activated_at
 * @property Carbon $last_seen_at
 * @property Carbon|null $released_at
 */
#[Fillable(['installation_id', 'domain', 'status', 'first_activated_at', 'last_activated_at', 'last_seen_at', 'last_ip', 'reported_version', 'activation_count', 'released_at', 'released_by', 'release_reason'])]
class LicenseActivation extends Model
{
    /** @use HasFactory<LicenseActivationFactory> */
    use HasFactory, HasPublicId, LogsModelActivity, TracksAuthors;

    protected static string $activityLogName = 'licensing';

    /** @var list<string> Günlüğe giren alanlar (açık liste; son görülme gibi sık değişen alanlar girmez). */
    protected static array $activityLogAttributes = ['license_id', 'installation_id', 'domain', 'status', 'released_at', 'released_by', 'release_reason'];

    protected function casts(): array
    {
        return [
            'status' => ActivationStatus::class,
            'first_activated_at' => 'datetime',
            'last_activated_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'released_at' => 'datetime',
            'activation_count' => 'integer',
        ];
    }

    /** @return BelongsTo<License, $this> */
    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    /** @return BelongsTo<Installation, $this> */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(Installation::class);
    }

    /** @return BelongsTo<User, $this> */
    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function isActive(): bool
    {
        return $this->status === ActivationStatus::Active;
    }
}

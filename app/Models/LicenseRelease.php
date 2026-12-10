<?php

namespace App\Models;

use App\Enums\Licensing\ReleaseStatus;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Database\Factories\LicenseReleaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * ERP güncelleme paketi sürümü. Yayımlandıktan sonra sürüm numarası, paket ve özeti DEĞİŞTİRİLEMEZ;
 * hatalı yayın `withdrawn` yapılır ve yeni sürüm üretilir.
 *
 * @property ReleaseStatus $status
 * @property Carbon|null $published_at
 * @property Carbon|null $withdrawn_at
 * @property Carbon|null $offline_signature_verified_at
 */
#[Fillable(['version', 'status', 'min_from_version', 'release_notes', 'package_path', 'package_size', 'sha256', 'inspection', 'failure_reason', 'published_at', 'withdrawn_at', 'withdrawn_reason', 'rollout_percent'])]
class LicenseRelease extends Model
{
    /** @use HasFactory<LicenseReleaseFactory> */
    use HasFactory, HasPublicId, LogsModelActivity, SoftDeletes, TracksAuthors;

    /** Yayımlandıktan sonra değişmez alanlar. */
    private const IMMUTABLE_WHEN_PUBLISHED = ['version', 'package_path', 'package_size', 'sha256', 'min_from_version'];

    protected static string $activityLogName = 'licensing';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['version', 'status', 'min_from_version', 'sha256', 'package_size', 'failure_reason', 'published_at', 'withdrawn_at', 'withdrawn_reason', 'rollout_percent'];

    protected static function booted(): void
    {
        static::updating(function (self $release): void {
            // Orijinal durum `published` ya da `withdrawn` ise (geri çekilmiş sürüm de bir kez yayımlanmıştır) paket kimliğini
            // belirleyen alanlar kilitlidir.
            if (! in_array($release->getOriginal('status'), [ReleaseStatus::Published, ReleaseStatus::Withdrawn], true)) {
                return;
            }

            if ($release->isDirty(self::IMMUTABLE_WHEN_PUBLISHED)) {
                throw new LogicException('A published release cannot change its version or package.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => ReleaseStatus::class,
            'inspection' => 'array',
            'changelog' => 'array',
            'package_size' => 'integer',
            'published_at' => 'datetime',
            'withdrawn_at' => 'datetime',
            'offline_signature_verified_at' => 'datetime',
        ];
    }

    public function isPublished(): bool
    {
        return $this->status === ReleaseStatus::Published;
    }
}

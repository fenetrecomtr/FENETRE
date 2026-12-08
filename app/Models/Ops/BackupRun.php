<?php

namespace App\Models\Ops;

use App\Models\Concerns\HasPublicId;
use App\Models\User;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Backup\BackupTrigger;
use App\Services\Ops\Backup\BackupType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Bir yedek çalıştırmasının kaydı. Kayıt eklenir, silinmez: dosya saklama süresini aşınca satır `pruned` olur.
 *
 * Çalışma sürerken (`running`) alanlar serbestçe yazılır; bittikten sonra kimlik ve dosya özeti alanları
 * (tür, dosya adı, boyut, sağlama toplamı ...) değişmez. Yalnız durum, doğrulama zamanı/özeti ve hata metni
 * güncellenebilir; böylece "bu dosya şu özetle alındı" kaydı sonradan örtülemez.
 *
 * @property int $id
 * @property string $public_id
 * @property BackupType $type
 * @property BackupTrigger $trigger
 * @property BackupStatus $status
 * @property string|null $file_name
 * @property int|null $size_bytes
 * @property string|null $sha256
 * @property string|null $compression
 * @property bool $is_encrypted
 * @property string|null $database_name_hash
 * @property int|null $tables_count
 * @property int|null $rows_estimate
 * @property int|null $migration_batch
 * @property string|null $app_version
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $verified_at
 * @property array<string, mixed>|null $verify_summary
 * @property string|null $error_message
 * @property int|null $duration_ms
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class BackupRun extends Model
{
    use HasPublicId;

    public const UPDATED_AT = null;

    /** Çalışma bittikten sonra da değişebilen alanlar. */
    private const MUTABLE_AFTER_FINISH = ['status', 'verified_at', 'verify_summary', 'error_message'];

    protected $guarded = ['id', 'public_id'];

    protected static function booted(): void
    {
        static::updating(function (self $run): void {
            if ($run->getRawOriginal('status') === BackupStatus::Running->value) {
                return;
            }

            $forbidden = array_diff(array_keys($run->getDirty()), self::MUTABLE_AFTER_FINISH);

            if ($forbidden !== []) {
                throw new LogicException('Tamamlanmış yedek kaydının şu alanları değiştirilemez: '.implode(', ', $forbidden));
            }
        });

        static::deleting(function (): never {
            throw new LogicException('Yedek kayıtları silinemez; saklama süresi dolan kayıt "pruned" olur.');
        });
    }

    protected function casts(): array
    {
        return [
            'type' => BackupType::class,
            'trigger' => BackupTrigger::class,
            'status' => BackupStatus::class,
            'is_encrypted' => 'boolean',
            'size_bytes' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'verified_at' => 'datetime',
            'verify_summary' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Diskte geri yüklenebilir bir dosyası var mı? */
    public function hasFile(): bool
    {
        return $this->file_name !== null && $this->status->hasFile();
    }
}

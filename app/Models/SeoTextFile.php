<?php

namespace App\Models;

use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Support\Activity\TextChangeSummary;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use App\Support\Seo\Enums\TextFileKey;
use App\Support\Seo\Enums\TextFileMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Panelden düzenlenen GEO/arama motoru metin dosyası (robots.txt, llms.txt vb.).
 *
 * Her kayıtta sürüm artar ve durum salt-ekleme sürüm geçmişine yazılır; sürüm numarası önbellek anahtarına girer.
 *
 * @property TextFileKey $key
 * @property TextFileMode $mode
 */
#[Fillable(['mode', 'content_before', 'content_after', 'is_enabled'])]
class SeoTextFile extends Model
{
    use BumpsSeoEpoch, LogsModelActivity, TracksAuthors;

    protected static string $activityLogName = 'seo';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['mode', 'is_enabled'];

    /**
     * Veritabanı varsayılanıyla aynı başlangıç sürümü: bellekteki model oluşturulduktan sonra `version` boş kalırsa
     * ilk güncelleme sürümü yine 1 yapar ve sürüm geçmişinde (dosya, sürüm) çifti çakışırdı.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['version' => 1];

    /** Bu yazma işlemine eklenecek sürüm notu (örn. geri yükleme). */
    public ?string $versionNote = null;

    /**
     * Yeni dosya kaydı oluşturur. Yol, tür, dil ve içerik türü kimliği belirleyen alanlardır ve toplu atamaya
     * kapalıdır (`$fillable` yalnızca düzenlenebilir alanları içerir); bu yöntem yalnızca güvenilir kod yollarından çağrılır.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function register(array $attributes): self
    {
        $file = (new self)->forceFill($attributes);
        $file->save();

        return $file;
    }

    /**
     * Kaydı işlem içinde ve satır kilidiyle yazar: sürüm, bellekteki eski değerden değil veritabanındaki güncel değerden
     * artırılır; eşzamanlı iki kayıt aynı sürümü üretip sürüm geçmişini çakıştıramaz.
     *
     * @param  array<string, mixed>  $options
     */
    public function save(array $options = []): bool
    {
        return DB::transaction(function () use ($options): bool {
            if ($this->exists) {
                $stored = static::query()->whereKey($this->getKey())->lockForUpdate()->value('version');

                if ($stored !== null) {
                    $this->version = max(0, (int) $stored);
                    $this->syncOriginalAttribute('version');
                }
            }

            return parent::save($options);
        });
    }

    protected function casts(): array
    {
        return [
            'key' => TextFileKey::class,
            'mode' => TextFileMode::class,
            'is_enabled' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $file): void {
            if ($file->isDirty(['mode', 'content_before', 'content_after', 'is_enabled'])) {
                $file->version++;
                $file->published_at = now();
            }
        });

        static::created(function (self $file): void {
            $file->recordVersion();

            if (filled($file->content_before) || filled($file->content_after)) {
                $file->logContentChange(null, null);
            }
        });

        static::updated(function (self $file): void {
            if ($file->wasChanged('version')) {
                $file->recordVersion();
            }

            if ($file->wasChanged(['content_before', 'content_after'])) {
                $file->logContentChange($file->getOriginal('content_before'), $file->getOriginal('content_after'));
            }
        });
    }

    /** @return HasMany<SeoTextFileVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(SeoTextFileVersion::class)->orderByDesc('version');
    }

    /** Geçerli durumu sürüm geçmişine ekler ve saklama sınırını aşan eski kayıtları temizler. */
    private function recordVersion(): void
    {
        $this->versions()->create([
            'version' => $this->version ?? 1,
            'mode' => $this->mode->value,
            'content_before' => $this->content_before,
            'content_after' => $this->content_after,
            'content_checksum' => hash('sha256', ($this->content_before ?? '')."\0".($this->content_after ?? '')),
            'changed_by' => auth()->id(),
            'note' => $this->versionNote,
        ]);

        $this->versions()->skip((int) config('seo.versions_keep'))->take(PHP_INT_MAX)->get()
            ->each(fn (SeoTextFileVersion $old) => $old->delete());
    }

    /**
     * İçerik değişikliğini etkinlik günlüğüne yazar: ham içerik değil, satır farkı ve sabit özet (`TextChangeSummary`).
     * Dosyayı kimin, hangi sürümle değiştirdiği (ve geri yükleme notu) kayda girer; sabotaj izi buradan sürülür.
     */
    private function logContentChange(?string $previousBefore, ?string $previousAfter): void
    {
        $summary = [
            'before' => TextChangeSummary::between($previousBefore, $this->content_before),
            'after' => TextChangeSummary::between($previousAfter, $this->content_after),
        ];

        activity('seo')
            ->event('content_changed')
            ->performedOn($this)
            ->withProperties([
                'path' => $this->path,
                'version' => $this->version,
                'note' => $this->versionNote,
                'ip' => request()->ip(),
                'diff' => array_filter($summary, fn (array $part): bool => $part['lines_added'] + $part['lines_removed'] > 0),
            ])
            ->log('content_changed');
    }
}

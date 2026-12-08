<?php

namespace App\Models;

use App\Enums\Billing\GrantSource;
use App\Enums\Licensing\LicenseStatus;
use App\Enums\Licensing\LicenseVerdict;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Services\Licensing\EntitlementResolver;
use Database\Factories\LicenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Bir müşteriye satılan lisans. Anahtar şifreli saklanır; `key` ve `key_hash` toplu atamaya KAPALIDIR
 * ve yalnızca `LicenseIssuer` tarafından üretilir/yenilenir. Arama `key_hash` (SHA-256) ile yapılır.
 *
 * @property LicenseStatus $status
 * @property GrantSource $source Lisansın kaynağı: elle, satın alma veya deneme.
 * @property ?LicenseVerdict $last_check_verdict
 * @property string $key Çözülmüş lisans anahtarı (yalnızca yetkili "göster" eyleminde okunur).
 * @property Carbon|null $status_changed_at
 * @property Carbon $issued_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $last_check_at
 */
#[Fillable(['customer_id', 'plan_id', 'signing_key_id', 'source', 'status', 'status_reason', 'status_changed_at', 'issued_at', 'expires_at', 'grace_days', 'max_activations', 'notes'])]
class License extends Model
{
    /** @use HasFactory<LicenseFactory> */
    use HasFactory, HasPublicId, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected static string $activityLogName = 'licensing';

    /** @var list<string> Günlüğe giren alanlar (açık liste; `key` ve `key_hash` ASLA girmez). */
    protected static array $activityLogAttributes = [
        'customer_id', 'plan_id', 'signing_key_id', 'key_hint', 'source', 'status', 'status_reason', 'status_changed_at',
        'issued_at', 'expires_at', 'grace_days', 'max_activations', 'notes',
    ];

    protected $attributes = [
        'status' => 'active',
        'source' => 'manual',
        'max_activations' => 1,
    ];

    /** @var list<string> Serileştirmede hiçbir koşulda dışarı çıkmayan alanlar. */
    protected $hidden = ['key', 'key_hash'];

    protected static function booted(): void
    {
        // İptal geri alınamaz: yalnızca arayüz/politika değil, kayıt düzeyinde de durum değişmez.
        static::updating(function (self $license): void {
            if ($license->isDirty('status') && $license->getOriginal('status') === LicenseStatus::Revoked) {
                throw new LogicException('A revoked license cannot change its status.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'key' => 'encrypted',
            'status' => LicenseStatus::class,
            'source' => GrantSource::class,
            'last_check_verdict' => LicenseVerdict::class,
            'status_changed_at' => 'datetime',
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_check_at' => 'datetime',
            'grace_days' => 'integer',
            'max_activations' => 'integer',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return BelongsTo<LicenseSigningKey, $this> */
    public function signingKey(): BelongsTo
    {
        return $this->belongsTo(LicenseSigningKey::class, 'signing_key_id');
    }

    /** @return HasMany<LicenseActivation, $this> */
    public function activations(): HasMany
    {
        return $this->hasMany(LicenseActivation::class);
    }

    /** @return HasMany<LicenseModule, $this> Plan dışı ek/çıkarılan modül istisnaları. */
    public function modules(): HasMany
    {
        return $this->hasMany(LicenseModule::class);
    }

    /** @return HasMany<LicenseModuleRequest, $this> */
    public function moduleRequests(): HasMany
    {
        return $this->hasMany(LicenseModuleRequest::class);
    }

    /** @return HasMany<LicenseCheckLog, $this> */
    public function checkLogs(): HasMany
    {
        return $this->hasMany(LicenseCheckLog::class);
    }

    /** Süre dolmuş mu? (`expires_at` boşsa süresizdir.) */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lte(now());
    }

    /** @return list<string> ERP'ye gönderilecek modül anahtarları (plan + ek − çıkarılan). */
    public function entitlementKeys(): array
    {
        return app(EntitlementResolver::class)->keysFor($this);
    }
}

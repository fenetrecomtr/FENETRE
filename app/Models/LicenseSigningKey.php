<?php

namespace App\Models;

use App\Enums\Licensing\SigningKeyStatus;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Database\Factories\LicenseSigningKeyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Lisans cevaplarını imzalayan RSA anahtarının GENEL kısmı. Özel anahtar veritabanında yoktur;
 * `SigningKeyManager` onu yapılandırılan dizinden `{kid}.pem` olarak okur. Anahtarlar silinmez, `retired` olur.
 *
 * @property SigningKeyStatus $status
 * @property Carbon|null $activated_at
 * @property Carbon|null $retired_at
 */
#[Fillable(['kid', 'algorithm', 'public_key_pem', 'fingerprint', 'status', 'min_client_version', 'activated_at', 'retired_at'])]
class LicenseSigningKey extends Model
{
    /** @use HasFactory<LicenseSigningKeyFactory> */
    use HasFactory, HasPublicId, LogsModelActivity, TracksAuthors;

    protected static string $activityLogName = 'licensing';

    /** @var list<string> Günlüğe giren alanlar (açık liste; genel anahtar metni günlüğe girmez). */
    protected static array $activityLogAttributes = ['kid', 'fingerprint', 'status', 'min_client_version', 'activated_at', 'retired_at'];

    protected function casts(): array
    {
        return [
            'status' => SigningKeyStatus::class,
            'activated_at' => 'datetime',
            'retired_at' => 'datetime',
        ];
    }

    /** @return HasMany<License, $this> Rotasyonda bu anahtara bağlanmış lisanslar. */
    public function licenses(): HasMany
    {
        return $this->hasMany(License::class, 'signing_key_id');
    }
}

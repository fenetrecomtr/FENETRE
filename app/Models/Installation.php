<?php

namespace App\Models;

use App\Listeners\Monitoring\InstallationObserver;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Models\Monitoring\InstallationMonitor;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Bir müşterinin satın aldığı ürünün tek bir kurulumu. */
#[Fillable(['label', 'domain', 'notes'])]
#[ObservedBy(InstallationObserver::class)]
class Installation extends Model
{
    use HasPublicId, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected static string $activityLogName = 'customers';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['label', 'domain', 'notes'];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<LicenseActivation, $this> Bu kurulumun lisans alan adı bağları. */
    public function activations(): HasMany
    {
        return $this->hasMany(LicenseActivation::class);
    }

    /** @return HasOne<InstallationMonitor, $this> Bu kurulumun sağlık izleyicisi (kurulum başına tam bir tane). */
    public function monitor(): HasOne
    {
        return $this->hasOne(InstallationMonitor::class);
    }
}

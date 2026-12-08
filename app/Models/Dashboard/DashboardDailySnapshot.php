<?php

namespace App\Models\Dashboard;

use Carbon\CarbonImmutable;
use Database\Factories\Dashboard\DashboardDailySnapshotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Günlük ölçüm tarihçesi (SALT-EKLEME): geçmiş gün sonradan değişmez, kayıt silinmez ve güncellenmez.
 * Anlık değer her zaman canlı hesaplanır; bu tablo yalnız eğilim ve grafik içindir.
 *
 * @property CarbonImmutable $snapshot_date
 * @property string $metric_key
 * @property string $currency Para birimi taşımayan sayaçlar için `XXX`.
 * @property string|null $amount
 * @property int|null $count
 */
#[Fillable(['snapshot_date', 'metric_key', 'currency', 'amount', 'count', 'captured_at'])]
class DashboardDailySnapshot extends Model
{
    /** @use HasFactory<DashboardDailySnapshotFactory> */
    use HasFactory;

    /** ISO 4217 "para birimi yok" kodu: sayaç ölçümleri bununla yazılır. */
    public const NO_CURRENCY = 'XXX';

    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Günlük ölçüm kayıtları değiştirilemez (salt-ekleme).'));
        static::deleting(fn () => throw new LogicException('Günlük ölçüm kayıtları silinemez (salt-ekleme).'));
    }

    protected function casts(): array
    {
        return [
            'snapshot_date' => 'immutable_date',
            'amount' => 'decimal:4',
            'count' => 'integer',
            'captured_at' => 'immutable_datetime',
        ];
    }
}

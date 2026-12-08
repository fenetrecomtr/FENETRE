<?php

namespace App\Models\Monitoring;

use App\Enums\Monitoring\RollupGranularity;
use Carbon\CarbonImmutable;
use Database\Factories\Monitoring\RollupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Saatlik veya günlük denetim özeti. Aynı dilim yeniden hesaplanabilir; uptime ve gecikme grafikleri buradan beslenir.
 *
 * @property RollupGranularity $granularity
 * @property CarbonImmutable $bucket_start
 */
#[Fillable([
    'monitor_id', 'granularity', 'bucket_start', 'total_count', 'ok_count', 'slow_count', 'failed_count',
    'maintenance_count', 'latency_sum_ms', 'latency_count', 'latency_min_ms', 'latency_max_ms', 'latency_p95_ms',
    'computed_at',
])]
class Rollup extends Model
{
    /** @use HasFactory<RollupFactory> */
    use HasFactory;

    protected $table = 'monitoring_rollups';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'granularity' => RollupGranularity::class,
            'bucket_start' => 'immutable_datetime',
            'computed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<InstallationMonitor, $this> */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(InstallationMonitor::class, 'monitor_id')->withTrashed();
    }
}

<?php

namespace App\Models\Monitoring;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bir bileşenin bir gündeki durum süreleri (saniye). Yalnız artan sayaçlardır; geçmiş düzeltilmez.
 *
 * @property CarbonImmutable $day
 * @property int $up_seconds
 * @property int $degraded_seconds
 * @property int $down_seconds
 * @property int $maintenance_seconds
 */
#[Fillable(['component_id', 'day', 'up_seconds', 'degraded_seconds', 'down_seconds', 'maintenance_seconds'])]
class ComponentDaily extends Model
{
    protected $table = 'monitoring_component_daily';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['day' => 'immutable_date'];
    }

    /** @return BelongsTo<Component, $this> */
    public function component(): BelongsTo
    {
        return $this->belongsTo(Component::class, 'component_id');
    }
}

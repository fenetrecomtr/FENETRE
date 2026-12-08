<?php

namespace App\Models\Support;

use Illuminate\Database\Eloquent\Model;

/** Gecelik özet istatistik satırı (kuyruk başına; `queue_id` null = tüm kuyruklar). */
class DailyStat extends Model
{
    protected $table = 'support_daily_stats';

    protected function casts(): array
    {
        return ['date' => 'date'];
    }
}

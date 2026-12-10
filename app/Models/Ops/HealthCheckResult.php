<?php

namespace App\Models\Ops;

use App\Services\Ops\Health\Checks\SchedulerCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;

/**
 * Bir sağlık denetiminin anlık sonucu (salt-ekleme, kısa ömürlü). Ham hata metni tutulmaz; `message_code`
 * çeviri anahtarıdır. Saklama süresi (`ops.health.retention_days`, varsayılan 14 gün) dolan satırlar
 * `model:prune` ile toplu silinir.
 *
 * @property int $id
 * @property HealthCheckKey $check_key
 * @property HealthStatus $status
 * @property string $message_code
 * @property array<string, scalar|null>|null $metrics
 * @property int $duration_ms
 * @property Carbon $checked_at
 */
class HealthCheckResult extends Model
{
    use MassPrunable;

    public const CREATED_AT = null;

    public const UPDATED_AT = null;

    /** Varsayılan saklama süresi (gün). */
    public const DEFAULT_RETENTION_DAYS = 14;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'check_key' => HealthCheckKey::class,
            'status' => HealthStatus::class,
            'metrics' => 'array',
            'duration_ms' => 'integer',
            'checked_at' => 'datetime',
        ];
    }

    /**
     * İnsan okunur mesaj: önce denetime özel çeviri (`messages.<denetim>.<kod>`), yoksa ortak çeviri
     * (`messages.common.<kod>`: `ok`, `check_failed`, `not_applicable`).
     */
    public function message(): string
    {
        $specific = 'ops_panel.health.messages.'.$this->check_key->value.'.'.$this->message_code;

        $replace = $this->check_key === HealthCheckKey::Scheduler
            ? ['minutes' => intdiv(SchedulerCheck::CRITICAL_AGE, 60)]
            : [];

        return Lang::has($specific) ? __($specific, $replace) : __('ops_panel.health.messages.common.'.$this->message_code);
    }

    /** @return Builder<static> */
    public function prunable(): Builder
    {
        $days = max(1, (int) config('ops.health.retention_days', self::DEFAULT_RETENTION_DAYS));

        return static::query()->where('checked_at', '<', now()->subDays($days));
    }
}

<?php

namespace App\Models\Monitoring;

use App\Enums\Monitoring\AlertChannel;
use App\Enums\Monitoring\HealthState;
use App\Models\User;
use Database\Factories\Monitoring\AlertSubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bir yöneticinin bir kanal için izleme uyarısı tercihi (kanal başına tek satır).
 *
 * @property AlertChannel $channel
 * @property HealthState $min_state
 */
#[Fillable(['user_id', 'channel', 'min_state', 'notify_flapping', 'notify_stale', 'notify_recovery', 'notify_tls'])]
class AlertSubscription extends Model
{
    /** @use HasFactory<AlertSubscriptionFactory> */
    use HasFactory;

    protected $table = 'monitoring_alert_subscriptions';

    protected $attributes = [
        'min_state' => 'degraded',
        'notify_flapping' => true,
        'notify_stale' => true,
        'notify_recovery' => true,
        'notify_tls' => true,
    ];

    protected function casts(): array
    {
        return [
            'channel' => AlertChannel::class,
            'min_state' => HealthState::class,
            'notify_flapping' => 'boolean',
            'notify_stale' => 'boolean',
            'notify_recovery' => 'boolean',
            'notify_tls' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models\Api;

use App\Models\Concerns\HasPublicId;
use App\Services\Api\ApiOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Webhook teslimat kaydı. `public_id` alıcıya `X-Webhook-Id` olarak gider; `event_id` aynı olayın tüm
 * teslimatlarında (yeniden oynatma dahil) aynıdır. Kayıt silinmez; saklama süresi dolunca `model:prune` toplu siler,
 * kişisel veri içerebilen `payload` ise daha erken boşaltılır (`WebhookRetention`).
 *
 * @property int $id
 * @property string $public_id
 * @property int $webhook_endpoint_id
 * @property string $event
 * @property string $event_id
 * @property string|null $payload
 * @property int $attempt
 * @property string $status
 * @property int|null $response_status
 * @property string|null $response_body
 * @property string|null $error
 * @property int|null $duration_ms
 * @property Carbon|null $next_attempt_at
 * @property int|null $replay_of_id
 * @property Carbon|null $created_at
 * @property Carbon|null $delivered_at
 */
class WebhookDelivery extends Model
{
    use HasPublicId, MassPrunable;

    public const UPDATED_AT = null;

    public const STATUS_PENDING = 'pending';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_RETRYING = 'retrying';

    public const STATUS_FAILED = 'failed';

    public const STATUS_ABANDONED = 'abandoned';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'attempt' => 'integer',
            'response_status' => 'integer',
            'duration_ms' => 'integer',
            'next_attempt_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<WebhookEndpoint, $this> */
    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(WebhookEndpoint::class, 'webhook_endpoint_id')->withTrashed();
    }

    /** @return BelongsTo<WebhookDelivery, $this> */
    public function replayOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replay_of_id');
    }

    /** Teslimat kesin sonuca ulaştı mı (başarılı ya da vazgeçilmiş)? */
    public function isTerminal(): bool
    {
        return in_array($this->status, [self::STATUS_SUCCEEDED, self::STATUS_FAILED, self::STATUS_ABANDONED], true);
    }

    /** @return Builder<static> */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(ApiOptions::webhookDeliveryRetentionDays()));
    }
}

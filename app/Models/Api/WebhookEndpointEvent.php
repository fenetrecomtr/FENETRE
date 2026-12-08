<?php

namespace App\Models\Api;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bir webhook ucunun abone olduğu tek olay (normalize abonelik satırı).
 *
 * @property int $id
 * @property int $webhook_endpoint_id
 * @property string $event
 */
class WebhookEndpointEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['webhook_endpoint_id', 'event'];

    /** @return BelongsTo<WebhookEndpoint, $this> */
    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(WebhookEndpoint::class, 'webhook_endpoint_id');
    }
}

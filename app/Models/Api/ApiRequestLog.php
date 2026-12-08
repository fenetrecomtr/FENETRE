<?php

namespace App\Models\Api;

use App\Models\User;
use App\Services\Api\ApiOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * API istek günlüğü: salt-ekleme ve kısa ömürlü. İstek/yanıt gövdesi ve gizli başlıklar saklanmaz;
 * yol, sorgu dizesi atılarak yazılır. Saklama süresi dolan kayıtlar `model:prune` ile toplu silinir.
 *
 * @property int $id
 * @property string|null $request_id
 * @property int|null $token_id
 * @property int|null $user_id
 * @property string $method
 * @property string $path
 * @property string|null $route_name
 * @property int $status
 * @property int $duration_ms
 * @property string $ip
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 */
class ApiRequestLog extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /** @return BelongsTo<PersonalAccessToken, $this> */
    public function token(): BelongsTo
    {
        return $this->belongsTo(PersonalAccessToken::class, 'token_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return Builder<static> */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(ApiOptions::logRetentionDays()));
    }
}

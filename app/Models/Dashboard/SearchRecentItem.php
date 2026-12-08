<?php

namespace App\Models\Dashboard;

use App\Models\User;
use App\Services\Search\SearchEntityType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kullanıcının son açtığı kayıt (komut paleti "Son Kayıtlar"). Kimlik olarak yalnız `public_id` (ULID) saklanır.
 *
 * @property SearchEntityType $entity_type
 */
#[Fillable(['user_id', 'entity_type', 'entity_public_id', 'title', 'subtitle', 'visited_at'])]
class SearchRecentItem extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'entity_type' => SearchEntityType::class,
            'visited_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

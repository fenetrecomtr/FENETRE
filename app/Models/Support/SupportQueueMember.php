<?php

namespace App\Models\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * Kuyruk üyeliği (ara tablo modeli).
 *
 * @property int $queue_id
 * @property int $user_id
 * @property bool $is_available
 * @property int|null $max_open_tickets
 * @property Carbon|null $last_assigned_at
 */
class SupportQueueMember extends Pivot
{
    protected $table = 'support_queue_members';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'last_assigned_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

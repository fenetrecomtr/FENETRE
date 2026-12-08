<?php

namespace App\Models\Dashboard;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Güvenlik uyarısının bir kullanıcı için ertelenmesi: `snoozed_until` geçene kadar uyarı o kullanıcıya gösterilmez.
 *
 * @property string $alert_key
 */
#[Fillable(['user_id', 'alert_key', 'snoozed_until', 'created_at'])]
class DashboardAlertDismissal extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'snoozed_until' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Süresi dolmamış (hâlâ ertelenmiş) kayıtlar.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('snoozed_until', '>', now());
    }
}

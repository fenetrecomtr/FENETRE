<?php

namespace App\Models\Support;

use App\Enums\Support\AccessTokenScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Müşteri takip bağlantısı jetonu. Veritabanında yalnız SHA-256 özeti bulunur; ham jeton e-postadadır.
 *
 * @property AccessTokenScope $scope
 * @property Carbon $expires_at
 * @property Carbon|null $revoked_at
 */
class AccessToken extends Model
{
    protected $table = 'support_access_tokens';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'scope' => AccessTokenScope::class,
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }

    public function isUsable(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }
}

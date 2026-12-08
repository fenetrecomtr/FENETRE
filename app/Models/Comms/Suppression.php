<?php

namespace App\Models\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\SuppressionReason;
use App\Models\User;
use Database\Factories\Comms\SuppressionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Gönderim yapılmayacak adres. Adres şifreli saklanır; eşleştirme `address_hash` (HMAC) ile yapılır.
 * Kaldırma satırı silmez, `lifted_at` doldurur (iz kalır).
 *
 * @property MessageChannel $channel
 * @property SuppressionReason $reason
 * @property Carbon|null $expires_at
 * @property Carbon|null $lifted_at
 */
#[Fillable(['channel', 'address_hash', 'address_encrypted', 'reason', 'source_message_id', 'note', 'created_by', 'expires_at', 'lifted_at', 'lifted_by'])]
class Suppression extends Model
{
    /** @use HasFactory<SuppressionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'comms_suppressions';

    protected $hidden = ['address_encrypted'];

    protected function casts(): array
    {
        return [
            'channel' => MessageChannel::class,
            'reason' => SuppressionReason::class,
            'address_encrypted' => 'encrypted',
            'expires_at' => 'datetime',
            'lifted_at' => 'datetime',
        ];
    }

    /** Kayıt şu an geçerli mi (kaldırılmamış ve süresi dolmamış)? */
    public function isEffective(): bool
    {
        return $this->lifted_at === null && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /** @param  Builder<self>  $query */
    public function scopeEffective(Builder $query): void
    {
        $query->whereNull('lifted_at')->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** @return BelongsTo<OutboundMessage, $this> */
    public function sourceMessage(): BelongsTo
    {
        return $this->belongsTo(OutboundMessage::class, 'source_message_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

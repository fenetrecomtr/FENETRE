<?php

namespace App\Models\Support;

use App\Enums\Support\BlockedSenderType;
use App\Models\Concerns\TracksAuthors;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Engellenen gönderici (e-posta, alan adı veya IP). Süresi dolan kayıt geçersizdir.
 *
 * @property BlockedSenderType $type
 */
#[Fillable(['type', 'value', 'reason', 'expires_at'])]
class BlockedSender extends Model
{
    use TracksAuthors;

    protected $table = 'support_blocked_senders';

    protected function casts(): array
    {
        return [
            'type' => BlockedSenderType::class,
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Süresi dolmamış kayıtlar.
     *
     * @param  Builder<self>  $query
     */
    public function scopeEffective(Builder $query): void
    {
        $query->where(fn (Builder $inner) => $inner->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** Değer normalizasyonu: küçük harf, boşluksuz. */
    public function setValueAttribute(string $value): void
    {
        $this->attributes['value'] = mb_strtolower(trim($value));
    }
}
